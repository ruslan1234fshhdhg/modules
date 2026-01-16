<?php
namespace My\BreezImport;

use Bitrix\Main\Web\HttpClient;
use Bitrix\Main\Web\Json;

class Integration
{
    // --- НАСТРОЙКИ ---
    // Укажи здесь ID твоего инфоблока с товарами (число)
    const IBLOCK_ID = 1; 
    
    // Сюда вставь точный адрес API, который выдаст Breez
    // Пока стоит заглушка, замени её на реальную ссылку
    const API_URL = 'https://api.breez.ru/goods/list'; 
    // -----------------

    public static function runImport()
    {
        // 1. Делаем запрос
        $httpClient = new HttpClient();
        // Если Breez требует ключ API в заголовке, раскомментируй строку ниже:
        // $httpClient->setHeader('Authorization', 'Bearer ТВОЙ_КЛЮЧ');
        
        $response = $httpClient->get(self::API_URL);
        
        // Если сервер ответил ошибкой (не 200)
        if ($httpClient->getStatus() !== 200) {
            // Возвращаем строку агента, чтобы он попробовал позже
            return "\My\BreezImport\Integration::runImport();"; 
        }

        // 2. Разбираем ответ
        try {
            $data = Json::decode($response);
        } catch (\Exception $e) {
            return "\My\BreezImport\Integration::runImport();";
        }

        // Подключаем работу с инфоблоками
        \CModule::IncludeModule('iblock');
        $el = new \CIBlockElement;

        // ВАЖНО: нужно посмотреть структуру JSON от Breez.
        // Обычно список товаров лежит внутри какого-то поля, например 'items' или 'products'.
        // Если товары приходят сразу списком, оставь просто $data.
        $items = $data['items'] ?? $data; 

        if (!is_array($items)) {
             return "\My\BreezImport\Integration::runImport();";
        }

        foreach ($items as $item) {
            // Берем ID товара из базы Breez (он нужен для проверки дублей)
            // Уточни у них название поля: id, uuid, article или code
            $externalId = $item['id']; 
            $name = $item['name']; // Название товара

            if (!$externalId) continue;

            // 3. Ищем, есть ли такой товар у нас
            $arFilter = [
                "IBLOCK_ID" => self::IBLOCK_ID,
                "XML_ID"    => $externalId // Ищем по внешнему коду
            ];
            $res = \CIBlockElement::GetList([], $arFilter, false, false, ["ID"]);
            
            // Данные для записи
            $arFields = [
                "IBLOCK_ID" => self::IBLOCK_ID,
                "NAME"      => $name,
                "XML_ID"    => $externalId,
                "ACTIVE"    => "Y",
            ];

            // Если товар найден - обновляем, если нет - создаем
            if ($ob = $res->GetNextElement()) {
                $existingFields = $ob->GetFields();
                $el->Update($existingFields['ID'], $arFields);
            } else {
                // Генерируем символьный код из названия
                $arFields["CODE"] = \CUtil::translit($name, "ru", ["replace_space"=>"-","replace_other"=>"-"]);
                $el->Add($arFields);
            }
        }

        // Возвращаем имя функции для следующего запуска агента
        return "\My\BreezImport\Integration::runImport();";
    }
}
?>