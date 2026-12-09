# Spec — Queues: Async Jobs Processing

**SDD3**: 2026-12-04-performance-async  
**Responsable**: D2, D3, D6

---

## Setup Redis Queue

```php
// config/queue.php
'default' => env('QUEUE_CONNECTION', 'redis'),

'redis' => [
    'driver' => 'redis',
    'connection' => 'default',
    'queue' => 'default',
    'retry_after' => 90,
    'block_for' => null,
],
```

---

## Queue Jobs

### 1. SendConfirmationEmail

**Trigger**: Cuando Order creada o estado = confirmed

```php
// app/Jobs/SendConfirmationEmail.php
namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendConfirmationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [1, 10, 60]; // D3: exponential backoff (segundos)

    public function __construct(public Order $order) {}

    public function handle()
    {
        try {
            Mail::send('emails.order-confirmation', ['order' => $this->order], 
                function ($msg) {
                    $msg->to($this->order->email ?? 'admin@example.com');
                }
            );

            Log::info('Email sent for order', ['order_id' => $this->order->id]);
        } catch (\Exception $e) {
            Log::error('Email failed', ['order_id' => $this->order->id, 'error' => $e->getMessage()]);
            
            if ($this->attempts() < 3) {
                // Retry con backoff
                $this->release($this->backoff[$this->attempts() - 1]);
            } else {
                // Dead letter: marcar como failed
                Log::error('Email job failed after 3 retries', ['order_id' => $this->order->id]);
            }
        }
    }

    public function failed(\Throwable $exception)
    {
        Log::critical('Job permanently failed', ['order_id' => $this->order->id, 'exception' => $exception->getMessage()]);
    }
}
```

**Dispatch**:
```php
// app/Http/Controllers/OrderController.php
public function store(StoreOrderRequest $request)
{
    $order = Order::create($request->validated());
    
    // Dispatch job (no bloquea)
    SendConfirmationEmail::dispatch($order);
    
    return response()->json($order, 201);
}
```

---

### 2. SendReservationConfirmation

**Trigger**: Cuando Reservation status = confirmed

```php
// app/Jobs/SendReservationConfirmation.php
class SendReservationConfirmation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [1, 10, 60];

    public function __construct(public Reservation $reservation) {}

    public function handle()
    {
        // Enviar email de confirmación de reserva
        Mail::send('emails.reservation-confirmed', ['reservation' => $this->reservation], ...);
        Log::info('Reservation email sent', ['reservation_id' => $this->reservation->id]);
    }

    public function failed(\Throwable $exception)
    {
        Log::critical('Reservation email failed', ['reservation_id' => $this->reservation->id]);
    }
}
```

---

### 3. GenerateReport (Bonus)

**Trigger**: Cron daily, genera reportes de órdenes/reservas

```php
// app/Jobs/GenerateReport.php
class GenerateReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;

    public function __construct(public $tenantId, public $type) {} // type = 'orders' | 'reservations'

    public function handle()
    {
        $data = match($this->type) {
            'orders' => Order::where('tenant_id', $this->tenantId)->get(),
            'reservations' => Reservation::where('tenant_id', $this->tenantId)->get(),
        };

        // Generar PDF, guardar en storage
        $fileName = "report-{$this->type}-{$this->tenantId}-" . now()->format('Y-m-d') . ".pdf";
        Storage::disk('local')->put("reports/{$fileName}", $pdf);

        Log::info('Report generated', ['file' => $fileName]);
    }
}
```

---

## Worker Configuration (D6)

### Supervisor

```ini
# /etc/supervisor/conf.d/laravel-worker.conf
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work redis --sleep=3 --tries=3
autostart=true
autorestart=true
stopwaitsecs=3600
stderr_logfile=/var/log/laravel/worker.err.log
stdout_logfile=/var/log/laravel/worker.out.log
numprocs=4
priority=999
```

**Start**:
```bash
supervisorctl reread
supervisorctl update
supervisorctl start laravel-worker:*
```

**Check**:
```bash
supervisorctl status
supervisorctl tail -f laravel-worker
```

---

## Monitoring

### Queue Status

```bash
# Ver jobs pending
php artisan queue:failed
php artisan queue:retry [id]
php artisan queue:work --max-jobs=1000 --max-time=3600  # limites de seguridad
```

### Logs

```php
// Escuchar en logs
tail -f storage/logs/laravel.log | grep "Job"
```

### Alerts (Fase 2)

```php
// app/Listeners/JobFailedListener.php
class JobFailedListener
{
    public function handle(JobFailed $event)
    {
        // Slack notification
        Notification::route('slack', env('SLACK_WEBHOOK'))
            ->notify(new JobFailedNotification($event));
    }
}
```

---

## Tests

```php
class QueueTest extends TestCase
{
    public function test_order_dispatches_email_job() {
        Bus::fake();

        $this->postJson('/orders', [...]);

        Bus::assertDispatched(SendConfirmationEmail::class);
    }

    public function test_email_job_retries_on_failure() {
        $job = new SendConfirmationEmail($order);
        $job->tries = 3;
        $job->backoff = [1, 10, 60];

        // Verificar retry logic
        $this->assertTrue($job->tries === 3);
    }
}
```

---

**Próximos**: specs/indexing.md, tasks.md
