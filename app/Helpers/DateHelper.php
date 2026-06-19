<?php

use Carbon\Carbon;

if (! function_exists('parseLocalDate')) {
    function parseLocalDate(string $dateString): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $dateString, 'Asia/Phnom_Penh');
    }
}

if (! function_exists('toLocalDateStr')) {
    function toLocalDateStr(Carbon $carbon): string
    {
        return $carbon->setTimezone('Asia/Phnom_Penh')->format('Y-m-d');
    }
}
