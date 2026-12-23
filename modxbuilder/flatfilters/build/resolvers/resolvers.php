<?php
// Модели индексов (ffIndex{id}) создаёт сам сайт: в архиве им не место.
if (glob($this->config['source_core'] . 'model/flatfilters/ffindex*') || glob($this->config['source_core'] . 'model/flatfilters/mysql/ffindex*')) {
    throw new RuntimeException('В исходниках есть модели индексов ffIndex*: собирайте на чистом сайте без конфигураций.');
}

return [
    'file' => [
        [
            'source' => $this->config['source_core'],
            'target' => "return MODX_CORE_PATH.'components/';",
        ],
        [
            'source' => $this->config['source_assets'],
            'target' => "return MODX_ASSETS_PATH.'components/';",
        ]
    ],
    'php' => [
        [
            'source' => $this->config['resolvers'].'resolver.tables.php'
        ],
        [
            'source' => $this->config['resolvers'].'resolver.access.php'
        ],
        [
            'source' => $this->config['resolvers'].'resolver.indexes.php'
        ],
    ]
];