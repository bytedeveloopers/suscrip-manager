@echo off
REM ===================================================================
REM Script para enviar emails diarios de Suscrip Manager
REM Ejecutar este archivo todos los dias a las 8:00 AM
REM ===================================================================

echo [%date% %time%] Iniciando envio de emails diarios...

REM Cambiar al directorio del proyecto
cd /d "C:\xampp\htdocs\suscrip-manager\backend"

REM Ejecutar el script PHP
C:\xampp\php\php.exe src\cron\daily_email_cron.php

echo [%date% %time%] Proceso completado.

REM Opcional: agregar pausa para ver el resultado (comentar en produccion)
REM pause
