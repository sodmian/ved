### При работе с файлом пресета необходимо руководствоваться следующим шаблоном:

```xml
<?xml version='1.0' standalone='yes'?>
<preset description="Произвольное описание">
    <table name="Имя таблицы базы данных"/>
    <fields>
        <field name="Поле таблицы базы данных" description="Произвольное описание">
            <exclude from="Доступные значения: filters, columns, rows, values"/>
            <select in="Доступные значения: filters, columns, rows, values"
                    function="Агрегатная функция SQL: avg, count, max, min, sum и т.д." distinct="true"/>
            <json key="%key%" value="%key1% %key2% %keyN%"/>
            <bind>
                <route name="Связанный URL-адрес"/>
            </bind>
            ...
        </field>
        ...
    </fields>
</preset>
```

- Атрибут `function` в теге `select` добавляется в том случае, если в атрибуте `in` указано значение `values`
- Значение `true` атрибута `distinct` в теге `select` отвечает за удаление дублирующих строк из результата запроса
