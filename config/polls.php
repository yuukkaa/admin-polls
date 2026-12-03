<?php

return [
    // Индивидуальный вариант №2
    'variant' => 2,

    // 7 символов, [A-Za-z0-9] без 0, O, o, 1, l, I (56 символов)
    'code_length' => 7,
    'code_alphabet' => '23456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz',
    'code_generation_attempts' => 5,

    // Часовой пояс отображения (в БД всегда хранится UTC)
    'timezone' => 'Europe/Moscow',

    // Порог подозрительности: секунд на один вопрос
    'suspicious_seconds_per_question' => 3,

    // Ограничения и защита от перебора
    'login_max_attempts' => 5,
    'login_lockout_seconds' => 60,

    'link_password_max_attempts' => 5,
    'link_password_lockout_seconds' => 600, // 10 минут

    'public_submit_rate_limit' => 10, // отправок в минуту с одного IP
    'api_rate_limit' => 60, // запросов в минуту на токен

    'visit_dedup_minutes' => 30,
];
