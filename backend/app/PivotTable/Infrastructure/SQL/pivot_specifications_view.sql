CREATE VIEW IF NOT EXISTS pivot_specifications_view AS
SELECT specs.f_id                  AS spec_id,
       specs.f_dt                  AS spec_date,
       spr_spec_status.f_name      AS spec_status,
       specs.f_num                 AS spec_num,
       JSON_OBJECT(
           'id', users.f_id,
           'lastname', users.f_name1,
           'firstname', users.f_name2
           )                       AS manager,
       specs.f_dogid               AS dog_id,
       dogs.f_dogname              AS dog_name,
       clients.f_id                AS client_id,
       clients.f_cname             AS client_name,
       specs.f_postid              AS post_id,
       shipments.f_status          AS shipment_status_id,
       spr_shipments_status.f_name AS shipment_status,
       routes.f_id                 AS route_id,
       routes.f_routetype          AS route_type_id,
       spr_routes_status.f_name    AS route_type,
       routes.f_p1dt               AS route_date_departure,
       routes.f_p2dt               AS route_date_arrival,
       routes_ktk.f_id             AS route_ktk_id,
       ktk.f_id                    AS ktk_id,
       ktk.f_num                   AS ktk_num
FROM veda_specs specs
         LEFT JOIN veda_spr AS spr_spec_status
                   ON (spr_spec_status.f_type = 6 AND spr_spec_status.f_num = specs.f_status)
         LEFT JOIN veda_users AS users ON specs.f_operid = users.f_id
         LEFT JOIN veda_dogs AS dogs ON specs.f_dogid = dogs.f_id
         LEFT JOIN veda_clients AS clients ON dogs.f_contrid = clients.f_id
         LEFT JOIN veda_shipments shipments ON shipments.f_id = specs.f_postid
         LEFT JOIN veda_spr AS spr_shipments_status
                   ON (spr_shipments_status.f_type = 43 AND spr_shipments_status.f_num = shipments.f_status)
         LEFT JOIN veda_routes routes ON routes.f_postid = specs.f_postid
         LEFT JOIN veda_spr AS spr_routes_status
                   ON (spr_routes_status.f_type = 42 AND spr_routes_status.f_num = routes.f_routetype)
         LEFT JOIN veda_routes_ktk AS routes_ktk ON routes_ktk.f_routeid = routes.f_id
         LEFT JOIN veda_ktk AS ktk ON ktk.f_id = routes_ktk.f_ktkid
