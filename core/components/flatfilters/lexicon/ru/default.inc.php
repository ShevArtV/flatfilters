<?php

$_lang['ff_frontend_depth'] = 'Глубина';
$_lang['ff_frontend_width'] = 'Ширина';
$_lang['ff_frontend_height'] = 'Высота';
$_lang['ff_frontend_vendor'] = 'Производитель';
$_lang['ff_frontend_parent'] = 'Категория';
$_lang['ff_frontend_price'] = 'Цена';
$_lang['ff_frontend_favorite'] = 'Рекомендованные';
$_lang['ff_frontend_new'] = 'Новинки';
$_lang['ff_frontend_popular'] = 'Популярные';
$_lang['ff_frontend_made_in'] = 'Страна изготовитель';
$_lang['ff_frontend_color'] = 'Цвет';
$_lang['ff_frontend_createdon'] = 'Дата создания';
$_lang['ff_frontend_modifications_value'] = 'Модификация';
$_lang['ff_frontend_modifications_remains'] = 'Остаток';
$_lang['ff_frontend_pagetitle'] = 'Заголовок';

$_lang['setting_ff_debug'] = 'Логирование';
$_lang['setting_ff_debug_desc'] = 'Логи пишутся в mxLogger (единственный приёмник). По умолчанию: Да (логирование включено).';
$_lang['setting_ff_log_level'] = 'Минимальный уровень логирования';
$_lang['setting_ff_log_level_desc'] = 'Записи ниже уровня не пишутся: debug, info, warning, error. По умолчанию: error. Требует mxLogger.';

$_lang['setting_ff_preset_names'] = 'Имя  используемых пресетов';
$_lang['setting_ff_preset_names_desc'] = 'по умолчанию {"filtering":"flatfilters", "pagination":"ff_pagination", "disabling":"ff_disabling"}';
$_lang['setting_ff_connector'] = 'Имя сниппета-коннектора';
$_lang['setting_ff_connector_desc'] = 'по умолчанию ffConnector';
$_lang['setting_ff_allowed_tpls'] = 'Разрешённые для индексации шаблоны';
$_lang['setting_ff_allowed_tpls_desc'] = '';
$_lang['setting_ff_js_path'] = 'Путь JavaScript фронтенда';
$_lang['setting_ff_js_path_desc'] = 'по умолчанию assets/components/flatfilters/js/web/flatfilters.js';
$_lang['setting_ff_js_config_path'] = 'Путь JavaScript конфигурации';
$_lang['setting_ff_js_config_path_desc'] = 'по умолчанию ./flatfilters.inc.js';
$_lang['setting_ff_tpls'] = 'Шаблоны, в которых выводятся фильтры';
$_lang['setting_ff_tpls_desc'] = '';
$_lang['setting_ff_show_parents_panel_for'] = 'Показывать панель выбора родителя для';
$_lang['setting_ff_show_parents_panel_for_desc'] = 'указывает для каких типов конфигураций показывать панель выбора родительских ресурсов.';
$_lang['setting_ff_show_groups_panel_for'] = 'Показывать панель выбора группы для';
$_lang['setting_ff_show_groups_panel_for_desc'] = 'указывает для каких типов конфигураций показывать панель выбора группы пользователей.';
$_lang['setting_ff_path_to_types'] = 'Путь к файлу с перечислением доступных типов конфигураций';
$_lang['setting_ff_path_to_types_desc'] = 'указывается относительно папки core/';
$_lang['setting_ff_resource_types'] = 'Список типов конфигурацмй для ресурсов';
$_lang['setting_ff_resource_types_desc'] = 'по умолчанию: resources,products';
$_lang['setting_ff_user_types'] = 'Список типов конфигурацмй для пользователей';
$_lang['setting_ff_user_types_desc'] = 'по умолчанию: customers';

$_lang['menu_ff_main_item'] = 'Фильтрация';
$_lang['ff_title_manage'] = 'Управление конфигурацией';
$_lang['ff_title_list'] = 'Список конфигураций';

$_lang['mgr_ff_item_title'] = 'Конфигурация &#171;[[+name]]&#187;';
$_lang['mgr_ff_new_title'] = 'Новая конфигурация';
$_lang['mgr_ff_default_name'] = 'Без названия';
$_lang['mgr_ff_btn_back'] = '<i class="icon icon-arrow-left"></i> Назад';
$_lang['mgr_ff_btn_save'] = 'Сохранить <i class="icon icon-save"></i>';
$_lang['mgr_ff_btn_add'] = 'Добавить <i class="icon icon-plus"></i>';
$_lang['mgr_ff_btn_clear_all'] = 'Очистить <i class="icon icon-trash"></i>';
$_lang['mgr_ff_btn_find'] = 'Найти <i class="icon icon-search"></i>';
$_lang['mgr_ff_btn_select_all'] = 'Выбрать всё';
$_lang['mgr_ff_btn_close'] = 'Закрыть';
$_lang['mgr_ff_default_value_desc'] = 'Если нужно задать параметры выборки заранее, используйте поля снизу. При этом фильтры, для которых задано значение по умолчанию, не будут показаны пользователю на фронте.';
$_lang['mgr_ff_type_resources'] = 'Ресурсы';
$_lang['mgr_ff_type_products'] = 'Товары';
$_lang['mgr_ff_type_customers'] = 'Пользователей';

$_lang['ff_type_varchar'] = 'Строка';
$_lang['ff_type_int'] = 'Число';
$_lang['ff_type_decimal'] = 'Десятичное число';
$_lang['ff_type_timestamp'] = 'Дата и время';
$_lang['ff_type_tinyint'] = 'Булево';

$_lang['ff_type_string'] = 'Как строка';
$_lang['ff_type_number'] = 'Как число';
$_lang['ff_type_date'] = 'Метка времени';
$_lang['ff_type_numrange'] = 'Диапазон';
$_lang['ff_type_daterange'] = 'Период';
$_lang['ff_type_multiple'] = 'Множественный';

$_lang['ff_compare_eq'] = 'Равно';
$_lang['ff_compare_gt'] = 'Больше';
$_lang['ff_compare_lt'] = 'Меньше';
$_lang['ff_compare_lteq'] = 'Меньше или равно';
$_lang['ff_compare_gteq'] = 'Больше или равно';
$_lang['ff_compare_in'] = 'В списке';
$_lang['ff_compare_between'] = 'Между';
$_lang['ff_compare_empty'] = 'Не указано';

$_lang['ff_msg_success_update'] = 'Конфигурация обновлена';
$_lang['ff_msg_success_create'] = 'Конфигурация сохранена';
$_lang['ff_msg_success_remove'] = 'Конфигурация удалена';

$_lang['ff_status_empty'] = 'Не проиндексировано';
$_lang['ff_status_indexing'] = 'Индексируется';
$_lang['ff_status_complete'] = 'Проиндексировано';

$_lang['ff_err_config_id'] = 'Конфигурация с ID = [[+configId]] не найдена.';
$_lang['ff_configuration_err_ns'] = 'Не указана конфигурация.';
$_lang['ff_configuration_err_nf'] = 'Конфигурация не найдена.';
$_lang['ff_configuration_err_nfs'] = 'Конфигурация с ID = [[+id]] не найдена.';
$_lang['ff_configuration_err_save'] = 'Не удалось сохранить конфигурацию.';
$_lang['ff_configuration_err_remove'] = 'Не удалось удалить конфигурацию.';
$_lang['ff_configuration_err_duplicate'] = 'Не удалось скопировать конфигурацию.';
$_lang['ff_err_filters'] = 'Не заданы фильтры или в них есть недопустимое поле, тип или условие.';
$_lang['ff_err_table'] = 'Не удалось создать или изменить таблицу индекса. Подробности — в журнале ошибок.';
$_lang['ff_err_tpl'] = 'Неизвестный шаблон строки.';
$_lang['ff_err_source'] = 'Подсказки для этого списка недоступны.';
$_lang['ff_err_indexing_locked'] = 'Эта конфигурация уже индексируется. Дождитесь окончания и повторите.';
$_lang['ff_err_indexing'] = 'Индексация прервана из-за ошибки. Подробности — в журнале ошибок.';
$_lang['ff_err_indexing_class'] = 'Для типа этой конфигурации не найден класс индексации.';

$_lang['area_limits'] = 'Пределы';
$_lang['area_output'] = 'Выдача';
$_lang['setting_ff_max_limit'] = 'Наибольшее число результатов на странице';
$_lang['setting_ff_max_limit_desc'] = 'Большее значение limit из запроса уменьшается до этого. На limit, заданный в вызове сниппета или пресете, не действует. По умолчанию: 100.';
$_lang['setting_ff_max_page'] = 'Наибольший номер страницы';
$_lang['setting_ff_max_page_desc'] = 'Больший номер страницы из запроса уменьшается до этого. По умолчанию: 10000.';
$_lang['setting_ff_max_values'] = 'Наибольшее число значений одного фильтра';
$_lang['setting_ff_max_values_desc'] = 'Лишние значения из запроса отбрасываются. По умолчанию: 200.';
$_lang['setting_ff_session_max_ids'] = 'Наибольшее число ID в сессии';
$_lang['setting_ff_session_max_ids_desc'] = 'Если найдено больше, список ID в сессии не хранится, а пагинация выполняет отбор заново. По умолчанию: 20000.';
$_lang['setting_ff_max_combinations'] = 'Наибольшее число строк индекса на один объект';
$_lang['setting_ff_max_combinations_desc'] = 'Ограничивает перебор сочетаний значений у товара с множеством опций. По умолчанию: 5000.';
$_lang['setting_ff_private_fields'] = 'Скрытые поля пользователей';
$_lang['setting_ff_private_fields_desc'] = 'Значения этих полей не выводятся в форму и ответ сервера в конфигурациях по пользователям. Через запятую.';
$_lang['setting_ff_check_published'] = 'Не показывать неопубликованные и удалённые';
$_lang['setting_ff_check_published_desc'] = 'Проверять публикацию и удаление ресурса при выдаче, даже если индекс ещё не обновлён. По умолчанию: Да.';
$_lang['setting_ff_check_context'] = 'Только ресурсы текущего контекста';
$_lang['setting_ff_check_context_desc'] = 'Показывать только ресурсы контекста, в котором открыта страница. По умолчанию: Нет.';
$_lang['setting_ff_stock_field'] = 'Поле остатка товара';
$_lang['setting_ff_stock_field_desc'] = 'Имя числового поля товара miniShop2: товары, у которых оно не больше нуля, не показываются. Пусто — остаток не проверяется.';
