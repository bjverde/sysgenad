@echo off 

ECHO Teste PhpUnit
cd ../../

REM ------------9.5.92.3.6 ---------------------REM ----
REM ECHO PHP 8.2.4 and PHPUnit 9.5.9 SiREM mples
REM D:\wamp64\bin\php\php8.2.0\php.exe D:\wamp64\bin\phpunit\phpunit-9.5.9.phar --colors=auto --bootstrap D:\wamp64\www\adiantiApp\sysgenad\init.php D:\wamp64\www\adiantiApp\sysgenad\app\tests\

REM ---------------- 13.1.14 -------------------------
ECHO PHP 8.5.0 and PHPUnit 13.1.14 Simples with Coverage
d:\wamp64\bin\php\php8.5.0\php.exe -d xdebug.mode=coverage d:\wamp64\bin\phpunit\phpunit-13.1.14.phar --coverage-html sysgenad\app\tests\phpunit-reports\code-coverage --testdox-html sysgenad\app\tests\phpunit-reports\code-report.html

cd app\tests\