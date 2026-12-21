# ODD Index — Estado activo (2026-12-20)

> **Archivados**: 46 archivos (23 ODDs + apply-progress) en `odd/archive/`.
> SDD Task Enhancements archivado en `openspec/archive/back/2026-12-19-task-enhancements/`.
> Verificación 2026-12-20: todos los ODDs 001-019 + U4T1-01..04 + SDD = PASS/CONFORM.
> Suite final: 134/135 tests (1 fallo `RegistrationTest` preexistente, no relacionado).
> Fix adicional 2026-12-20: `ContactController::destroy()` — guard `abort_if(!isOwner, 403)` añadido (gap de seguridad fuera de scope ODD-018).
> CI fixes 2026-12-20: `ci-test-sqlite-compat` + `ci-hardening-fixes` — 6 fixes aplicados (3 tests + 3 workflow).

---

## Activos — 2026-12-20

| ODD | Slug | Estado |
|-----|------|--------|
| ci-test-sqlite-compat | SQLite test compatibility fixes | DONE |
| ci-hardening-fixes | CI workflow hardening fixes | DONE |

---

## Pendiente activo

| Item | Fase | Estado | Bloqueado por |
|------|------|--------|---------------|
| U4T1-05 | 5 | BLOQUEADO | Repo del compañero + máquina ajena |

**U4T1-05**: `2026-12-19-u4t1-f5-validacion-cruzada-informe.md`
- A. Ficha de identificación — pendiente
- B. Despliegue propio en máquina ajena — pendiente
- C. Lista de cotejo al compañero — pendiente
- D. E2E (token + tenant + worker + persistencia) — pendiente
- E. Acta de verificación — pendiente
- F. Informe PDF (≤ 10 páginas) — pendiente

---

## Historial de ODDs archivados

### Correcciones backend (2026-12-09) — ARCHIVADOS ✅
| ODD | Slug | Veredicto |
|-----|------|-----------|
| 001 | blk-redis-cache-queue | PASS |
| 002 | high-tenant-isolation-guard | PASS |
| 003 | med-reservation-concurrency | PASS |
| 004 | low-hardening | PASS |

### Fortalecimiento de código (2026-12-19) — ARCHIVADOS ✅
| ODD | Slug | Veredicto |
|-----|------|-----------|
| 005 | med-order-fsm-guard | PASS |
| 006 | low-test-coverage | PASS |
| 007 | low-modelo-tenant-cleanup | PASS |

### Endurecimiento Docker Compose U4 T1 (2026-12-19) — ARCHIVADOS ✅
| ODD | Slug | Veredicto |
|-----|------|-----------|
| U4T1-01 | f1-auditoria-compose-endurecido | PASS |
| U4T1-02 | f2-multistage-nonroot | PASS |
| U4T1-03 | f3-cierre-puertos-datos | PASS |
| U4T1-04 | f4-healthchecks-orden-reinicio | PASS |

### UX/UI fase 1 (2026-12-19) — ARCHIVADOS ✅
| ODD | Slug | Veredicto |
|-----|------|-----------|
| 008 | low-projects-layout | PASS |
| 009 | low-task-list-ux | PASS |
| 010 | low-dashboard-ux | PASS |

### UX/UI fase 2 (2026-12-19) — ARCHIVADOS ✅
| ODD | Slug | Veredicto |
|-----|------|-----------|
| 011 | med-toast-notifications | PASS |
| 012 | low-auth-navbar-identity | PASS |
| 013 | low-projects-ux-accordion | PASS |
| 014 | low-dashboard-enhancements | PASS |
| 015 | low-contacts-polish | PASS |

### Features de equipo y seguridad (2026-12-19) — ARCHIVADOS ✅
| Item | Slug | Veredicto |
|------|------|-----------|
| ODD-016 | low-csv-export | PASS |
| ODD-017 | low-soft-deletes | PASS |
| ODD-018 | low-is-owner-roles | PASS (+ fix ContactController::destroy) |
| ODD-019 | low-logout-other-devices | PASS |
| SDD | task-enhancements (assigned_to / due_date / priority) | CONFORM |
