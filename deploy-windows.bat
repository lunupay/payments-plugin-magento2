@echo off
REM Lunu Payment Gateway - Windows Deployment Script
REM Version: 2.0.1
REM Author: Lunu Solutions GmbH

echo ==========================================
echo Lunu Payment Gateway - Windows Deployment
echo Version: 2.0.1
echo ==========================================
echo.

REM Check if running in Magento directory
if not exist "bin\magento" (
    echo [ERROR] Not in Magento root directory!
    echo Please run this script from your Magento installation root.
    pause
    exit /b 1
)

echo [OK] Magento directory detected
echo.

REM Create backup directory
set BACKUP_DIR=backup_%date:~-4,4%%date:~-10,2%%date:~-7,2%_%time:~0,2%%time:~3,2%%time:~6,2%
set BACKUP_DIR=%BACKUP_DIR: =0%
mkdir "%BACKUP_DIR%" 2>nul
echo [OK] Backup directory created: %BACKUP_DIR%

REM Step 1: Enable maintenance mode
echo.
echo Step 1: Enabling maintenance mode...
php bin\magento maintenance:enable
if %errorlevel% neq 0 (
    echo [ERROR] Failed to enable maintenance mode
    pause
    exit /b 1
)
echo [OK] Maintenance mode enabled

REM Step 2: Backup current modules
echo.
echo Step 2: Creating backup...
if exist "app\code" (
    xcopy /E /I /Y app\code "%BACKUP_DIR%\app\code" >nul
    echo [OK] Module backup created
)

REM Step 3: Enable Lunu module
echo.
echo Step 3: Enabling Lunu module...
php bin\magento module:enable Lunu_Merchant
if %errorlevel% neq 0 (
    echo [WARNING] Module may already be enabled
)
echo [OK] Module enabled

REM Step 4: Run setup upgrade
echo.
echo Step 4: Running setup upgrade...
php bin\magento setup:upgrade
if %errorlevel% neq 0 (
    echo [ERROR] Setup upgrade failed
    goto :rollback
)
echo [OK] Setup upgrade completed

REM Step 5: Compile dependency injection
echo.
echo Step 5: Compiling dependency injection...
php bin\magento setup:di:compile
if %errorlevel% neq 0 (
    echo [ERROR] DI compilation failed
    goto :rollback
)
echo [OK] DI compilation completed

REM Step 6: Deploy static content
echo.
echo Step 6: Deploying static content...
php bin\magento setup:static-content:deploy en_US -f
if %errorlevel% neq 0 (
    echo [WARNING] Static content deployment had warnings
)
echo [OK] Static content deployed

REM Step 7: Reindex
echo.
echo Step 7: Reindexing...
php bin\magento indexer:reindex
echo [OK] Reindex completed

REM Step 8: Clear cache
echo.
echo Step 8: Clearing cache...
php bin\magento cache:flush
if %errorlevel% neq 0 (
    echo [ERROR] Cache flush failed
    goto :rollback
)
echo [OK] Cache cleared

REM Step 9: Verify module
echo.
echo Step 9: Verifying module installation...
php bin\magento module:status Lunu_Merchant | find "Module is enabled"
if %errorlevel% neq 0 (
    echo [ERROR] Module verification failed
    goto :rollback
)
echo [OK] Module verified

REM Step 10: Disable maintenance mode
echo.
echo Step 10: Disabling maintenance mode...
php bin\magento maintenance:disable
echo [OK] Maintenance mode disabled

REM Success
echo.
echo ==========================================
echo    DEPLOYMENT COMPLETED SUCCESSFULLY!
echo ==========================================
echo.
echo Next steps:
echo 1. Configure the module in admin panel:
echo    Stores ^> Configuration ^> Sales ^> Payment Methods ^> Lunu Pay
echo.
echo 2. Test in sandbox mode first
echo.
echo 3. Monitor logs at: var\log\lunu.log
echo.
echo Backup location: %BACKUP_DIR%
echo.
pause
exit /b 0

REM Rollback procedure
:rollback
echo.
echo ==========================================
echo          DEPLOYMENT FAILED!
echo          Rolling back...
echo ==========================================
echo.
echo Disabling module...
php bin\magento module:disable Lunu_Merchant
php bin\magento cache:flush
php bin\magento maintenance:disable
echo.
echo [OK] Rollback completed
echo.
echo Check the following logs for details:
echo - var\log\system.log
echo - var\log\exception.log
echo.
echo Backup location: %BACKUP_DIR%
echo.
pause
exit /b 1

