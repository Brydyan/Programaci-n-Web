# Apply Progress — Mutaciones de pedidos, validación estricta e informe comparativo

**SDD**: `2026-11-17-pedidos-mutaciones-validacion` · **Ejecutor**: `/02-builder-sdd`
**Estado**: ☐ Pendiente · ☑ En curso · ☒ Completado

> Plantilla vacía. El Builder completa una fila por tarea: estado, commit, comando de verificación y
> resultado observado. Las desviaciones respecto a `tasks.md` se anotan en "Notas / desviaciones".

---

## Resumen

| Métrica | Valor |
|---|---|
| Tareas completadas | 0 / 21 |
| Tests | 0 / 16 |
| Commits | 0 |
| Evidencia `/docs` | 0 / 2 capturas |
| Informe | ☐ MD · ☐ PDF (páginas: —) |

---

## Progreso por tarea

| Tarea | Estado | Commit | Verificación (comando) | Resultado observado | Notas |
|---|---|---|---|---|---|
| A1 Entorno y dependencias | ☐ | | `.venv/bin/python -c "import fastapi,pydantic"` | | |
| A2 Línea base de la API | ☐ | | `curl -s :8000/openapi.json` | | |
| A3 pytest dev dependency | ☐ | | `.venv/bin/pytest --version` | | |
| A4 Vía de MD → PDF | ☐ | | `which pdflatex weasyprint pandoc` | | |
| B1 Resolutor tenant→pedido | ☐ | | `grep -n "_resolver_pedido" main.py` | | |
| B2 Modelos Pydantic | ☐ | | `python -c "from main import PedidoEntrada"` | | |
| B3 Seed normalizado | ☐ | | `curl -s :8000/api/tienda_norte/pedidos` | | |
| B4 Fix GET por id | ☐ | | `curl -i :8000/api/tienda_norte/pedidos/3` | | |
| C1 PUT estado | ☐ | | `curl -i -X PUT .../estado -d '{"estado":"Pagado"}'` | | |
| C2 DELETE | ☐ | | `curl -i -X DELETE .../pedidos/1` | | |
| C3 POST validado | ☐ | | `curl -i -X POST .../pedidos -d '{"cantidad":0,...}'` | | |
| C4 response_model | ☐ | | `curl -s :8000/openapi.json` | | |
| D1 Fixture de aislamiento | ☐ | | `.venv/bin/pytest -q tests/test_pedidos.py` | | |
| D2 Tests validación/escritura | ☐ | | `.venv/bin/pytest -q -k "valid or estado"` | | |
| D3 Tests aislamiento | ☐ | | `.venv/bin/pytest -q -k "aisla or tenant"` | | |
| D4 Tests regresión/listado | ☐ | | `.venv/bin/pytest -q -k "get or list"` | | |
| D5 Suite verde | ☐ | | `.venv/bin/pytest -q` | | |
| E1 /docs y /redoc | ☐ | | `curl -o /dev/null -w "%{http_code}" :8000/docs` | | |
| E2 Captura endpoints | ☐ | | `docs/capturas/docs-endpoints.png` | | |
| E3 Captura prueba 422/200 | ☐ | | `docs/capturas/docs-prueba.png` | | |
| E4 Transcripción de pruebas | ☐ | | `docs/capturas/pruebas.txt` | | |
| E5 Capturas = implementación | ☐ | | revisión visual | | |
| F1 Informe MD | ☐ | | `docs/informe-comparativo.md` | | |
| F2 Rigor de las celdas | ☐ | | revisión del cuadro | | |
| F3 Capturas en el informe | ☐ | | enlaces relativos correctos | | |
| F4 PDF de 1 página | ☐ | | `pdfinfo docs/informe-comparativo.pdf` | | |
| F5 Checklist de la spec | ☐ | | `specs/informe-comparativo.md` §8 | | |
| G1 Progress completo | ☐ | | este archivo | | |
| G2 pytest verde + repo limpio | ☐ | | `.venv/bin/pytest -q && git status` | | |
| G3 Resumen de entrega | ☐ | | — | | |

---

## Notas / desviaciones

| # | Tarea | Desviación | Motivo | Aprobado por |
|---|---|---|---|---|
| — | — | — | — | — |

---

## Evidencia

### Capturas `/docs`

| Archivo | Descripción | Origen |
|---|---|---|
| `docs/capturas/docs-endpoints.png` | Lista de endpoints en Swagger UI | (pendiente) |
| `docs/capturas/docs-prueba.png` | Prueba ejecutada: 422 de validación o 200 del PUT | (pendiente) |
| `docs/capturas/pruebas.txt` | Transcripción curl de las 6 pruebas | (pendiente) |

### Salida de tests

```
(pendiente)
```

### Verificación de 1 página del PDF

```
$ pdfinfo docs/informe-comparativo.pdf | grep Pages
(pendiente)
```
