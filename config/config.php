<?php

$rutaProyecto = str_replace('\\', '/', dirname(__DIR__));

$rutaServidor = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);

$base_url = str_replace($rutaServidor, '', $rutaProyecto);