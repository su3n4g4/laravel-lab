<?php

/*
 * 実験機能の設定。実験機能はlocal / testing環境でだけ登録される。
 */
return [

    // GreeterインターフェースにBindする実装。ja または en
    'greeter' => env('LAB_GREETER', 'ja'),

    // trueにすると、Service Providerのregister / bootをログに出す。
    // すべてのリクエストとArtisan Commandで出るため、既定は無効。
    'log_boot' => (bool) env('LAB_LOG_BOOT', false),

];
