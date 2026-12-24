# FlatFilters (MODX 2)

- Требования к поведению — `openspec/specs/<capability>/spec.md`. Смена поведения — change в `openspec/changes/`
  (`proposal.md`, `tasks.md`, дельты спек), перед мержем `openspec archive`. Проверка: `openspec validate --all --strict --no-interactive`.
- Тесты без установленного MODX: `php dev/tests/run.php`, `node dev/tests/page.mjs`.
- Репозиторий публичный: подробности уязвимостей в коммиты, changelog и спеки не писать.
- Новый процессор или страница админки: `ffProcessorAccess` / `ffAccess::allowed()` обязательны.
- Значения из запроса читать через `ffRequest`, выводить через `ffHtml::escape`.
- `js/mgr/*.min.js` собираются из соседних `.js`; при правке поднимать `?v=` в контроллерах.
- Линия MODX 3 — отдельный репозиторий `flatfilters3`; одинаковые исправления вносить в обе линии.
