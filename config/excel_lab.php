<?php

declare(strict_types=1);

return [
    /*
     | Excel lab / bulk workbook tools. Off by default — routes under
     | /api/excel-lab/* refuse when disabled.
     */
    'enabled' => (bool) env('EXCEL_LAB_ENABLED', false),
];
