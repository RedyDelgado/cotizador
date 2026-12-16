@echo off
rem Recolector de NEOESTADO (corre en una PC del Peru: el SEACE y SERVIR bloquean al VPS).
rem Descarga una vez lo que necesitan todos los suscriptores y lo sube al panel; el VPS arma y envia los informes.
rem La tarea programada «NEOESTADO recolector» lo lanza cada 15 minutos (06:30 a 22:30) y despierta la PC,
rem a traves de recolector-oculto.vbs para que no aparezca ninguna ventana.
rem Si la ultima descarga tiene menos de 3 horas y cubre a todos, termina enseguida sin consultar nada.
cd /d "%~dp0"
set NEOESTADO_ENV=%~dp0recolector.env
set NEOESTADO_ESTADO=%~dp0recolector-data\estado.json
"%~dp0venv\Scripts\python.exe" bot.py --recolectar >> "%~dp0logs\recolector.log" 2>&1
