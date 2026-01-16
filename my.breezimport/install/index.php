<?
use Bitrix\Main\ModuleManager;

// Класс должен называться так же, как папка модуля, но точка меняется на подчеркивание
class my_breezimport extends CModule
{
    var $MODULE_ID = "my.breezimport";
    var $MODULE_VERSION;
    var $MODULE_VERSION_DATE;
    var $MODULE_NAME = "Интеграция с Breez";
    var $MODULE_DESCRIPTION = "Модуль импорта товаров через API";

    // Вот этот блок мы пропустили в прошлый раз, а он важен:
    public function __construct()
    {
        $arModuleVersion = array();
        
        // Подключаем файл версии
        include(__DIR__."/version.php");

        if (is_array($arModuleVersion) && array_key_exists("VERSION", $arModuleVersion))
        {
            $this->MODULE_VERSION = $arModuleVersion["VERSION"];
            $this->MODULE_VERSION_DATE = $arModuleVersion["VERSION_DATE"];
        }
    }

    public function DoInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);
    }

    public function DoUninstall()
    {
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }
}
?>