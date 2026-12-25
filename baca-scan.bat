@echo off
rem Alat baca lembar jawaban (Penilaian - Ujian Manual - Koreksi dengan Scan). Gratis, jalan di komputer ini.
rem Cara pakai: klik dua kali file ini, biarkan jendelanya terbuka selama mengoreksi, tutup jendelanya kalau sudah selesai.
rem Foto yang dikirim ustadz ke website diambil ke sini, dibaca, lalu tulisannya dikirim balik ke website.
title Alat baca lembar jawaban
cd /d "%~dp0"
set "ALAT=D:\pembaca-tulisan"
if not exist "%ALAT%\llama\llama-server.exe" (
    echo Alat bacanya tidak ada di %ALAT%. Jawaban tetap bisa ditulis sendiri di halaman koreksi.
    pause
    exit /b 1
)
start "" /b "%ALAT%\llama\llama-server.exe" -m "%ALAT%\model\nuqta-ocr-0.8b-Q4_K_M.gguf" --mmproj "%ALAT%\model\nuqta-ocr-0.8b-mmproj-f16.gguf" -c 8192 -np 1 --image-max-tokens 4096 --temp 0 --top-k 1 --reasoning-budget 0 --no-webui --host 127.0.0.1 --port 8090 -t 6 --log-disable
echo Alat baca menyala. Biarkan jendela ini terbuka, tutup kalau sudah selesai mengoreksi.
echo Laptop tidak tidur sendiri selama jendela ini terbuka. Colokkan pengisi dayanya dan jangan tutup layarnya.
php -d extension=ffi artisan scan:baca
pause
