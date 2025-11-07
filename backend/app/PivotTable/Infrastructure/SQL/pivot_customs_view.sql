CREATE VIEW IF NOT EXISTS pivot_customs_view AS
select `d`.`f_specid` AS `spec_id`,
       `d`.`f_id` AS `custom_id`,
       case
           `d`.`f_operto` when 0 then 'Не назначен спец ТО' else 'Назначен спец ТО'
       end AS `custom_TF_manager_TO`,
       case
           when `s`.`f_status` in (0, 1, 4, 5) then 'До пути'
           when `s`.`f_status` = 15 then 'В пути'
           when `s`.`f_status` in (2, 7, 8, 14, 16, 17, 18, 19) then 'Прибыл'
           when `s`.`f_status` = 6 then 'Закрыта'
       end AS `spec_group_status`,
       case `s`.`f_uvedto`
           when 1 then 'Есть уведомление в специф' else 'Нет уведомления в специф'
       end AS `specs_TF_notific_TO`,
       case `d`.`f_status`
           when 17 then 'ДТ выпущена'
           when 30 then 'Удалено/архив/нет данных'
           when 20 then 'Отказ в выпуске'
           else 'Другое'
       end AS `custom_status_grouped`
from ((`veda_dt` `d` left join `veda_specs` `s` on (`s`.`f_id` = `d`.`f_specid`))
    left join `veda_dogs` on (`s`.`f_dogid` = `veda_dogs`.`f_id`))
    left join `veda_clients` `c` on (`c`.`f_id` = `veda_dogs`.`f_contrid`)