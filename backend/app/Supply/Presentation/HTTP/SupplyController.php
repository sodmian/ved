<?php

namespace App\Supply\Presentation\HTTP;

use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SupplyController extends Controller
{
    public function show(int $id): JsonResponse
    {
        if (!DB::scalar('SELECT COUNT(*) FROM veda_specs WHERE f_id=:id', ['id' => $id])) {
            abort(Response::HTTP_NOT_FOUND);
        }

        // ID основной заявки
        $parentSpecId = DB::scalar('SELECT f_parentspecid FROM veda_specs WHERE f_id=:id', ['id' => $id]);

        // Контейнеры
        $transportContainers = DB::scalar('SELECT getKTKNums(:id, 1)', ['id' => $id]);

        // Заявка
        $application = [
            // Название
            'name' => DB::scalar(
                "SELECT CONCAT(lcld.f_dogname,'/',lclsp.f_num)
                            FROM veda_dogs lcld,veda_specs lclsp
                            WHERE lclsp.f_dogid=lcld.f_id AND lclsp.f_id=:id",
                ['id' => $id]
            ),

            // Полное название
            'fullName' => DB::scalar(
                "SELECT CONCAT(lclspr.f_dopprstr,' ',lcld.f_dogname,'/',lclsp.f_num,'/',lclo.f_abbr,'/', lclcl.f_cname,' (ИД ',lclsp.f_id,')')
                            FROM veda_spr lclspr,veda_specs lclsp,veda_dogs lcld,veda_clients lclcl,veda_clients lclo
                            WHERE lclspr.f_type=33 AND lclspr.f_num=lclsp.f_typez AND lclcl.f_id=lcld.f_contrid
                            AND lclo.f_id=lcld.f_orgid AND lclsp.f_dogid=lcld.f_id AND lclsp.f_id=:id",
                ['id' => $id]
            ),

            // Путь к папке на диске
            'pathToFolderOnDrive' => DB::scalar(
                'SELECT lsp.f_dirmain FROM veda_specs lsp WHERE lsp.f_id=:id',
                ['id' => $id]
            ),
        ];

        // Если заявка не основная
        if ($parentSpecId > 0) {
            // Основная заявка
            $application['root'] = DB::scalar(
                "SELECT CONCAT(lclspr.f_dopprstr,' ',lcld.f_dogname,'/',lclsp.f_num,'/',lclo.f_abbr,'/',lclcl.f_cname,' (ИД ',lclsp.f_id,')')
                            FROM veda_spr lclspr,veda_specs lclsp,veda_dogs lcld,veda_clients lclcl,veda_clients lclo
                            WHERE lclspr.f_type=33 AND lclspr.f_num=lclsp.f_typez AND lclcl.f_id=lcld.f_contrid
                            AND lclo.f_id=lcld.f_orgid AND lclsp.f_dogid=lcld.f_id AND lclsp.f_id=:f_parentspecid",
                ['f_parentspecid' => $parentSpecId]
            );

            // Доп. спецификации
            $application['additionalSpecifications'] = DB::scalar(
                "SELECT GROUP_CONCAT((
                                SELECT CONCAT(lclspr.f_dopprstr,' ',lcld.f_dogname,'/',lclsp.f_num,'/',lclo.f_abbr,'/',lclcl.f_cname,' (ИД ',lclsp.f_id,')')
                            FROM veda_spr lclspr,veda_specs lclsp,veda_dogs lcld,veda_clients lclcl,veda_clients lclo
                            WHERE lclspr.f_type=33 AND lclspr.f_num=lclsp.f_typez AND lclcl.f_id=lcld.f_contrid
                            AND lclo.f_id=lcld.f_orgid AND lclsp.f_dogid=lcld.f_id AND lclsp.f_id=lspp.f_id) SEPARATOR '')
                            FROM veda_specs lspp
                            WHERE lspp.f_parentspecid=:f_parentspecid",
                ['f_parentspecid' => $parentSpecId]
            );
        }

        // Статус заявки
        $application['status'] = DB::scalar(
            'SELECT (SELECT f_name FROM veda_spr WHERE f_type=6 AND f_num=lsp.f_status)
                            FROM veda_specs lsp
                            WHERE lsp.f_id=:id',
            ['id' => $id]
        );

        // Менеджер
        $manager = DB::scalar(
            "SELECT (SELECT CONCAT(f_name1,' ',f_name2)
                            FROM veda_users
                            WHERE f_id=lsp.f_operid)
                            FROM veda_specs lsp
                            WHERE lsp.f_id=:id",
            ['id' => $id]
        );

        // Бухгалтер
        $accountant = DB::scalar(
            "SELECT (SELECT CONCAT(f_name1,' ',f_name2)
                            FROM veda_users
                            WHERE f_id=lsp.f_buhid)
                            FROM veda_specs lsp
                            WHERE lsp.f_id=:id",
            ['id' => $id]
        );

        $dateOf = [
            // Дата передачи груза клиенту
            'handover' => DB::scalar(
                "SELECT DATE_FORMAT(lsp.f_dttoclnt,'%d.%m.%Y')
                            FROM veda_specs lsp
                            WHERE lsp.f_id=:id",
                ['id' => $id]
            ),

            // Дата внесения информации о передаче груза
            'transferOfDocuments' => DB::scalar(
                "SELECT DATE_FORMAT(lsp.f_dtsenddoctoclnt,'%d.%m.%Y')
                            FROM veda_specs lsp
                            WHERE lsp.f_id=:id",
                ['id' => $id]
            ),

            // Дата передачи груза клиенту по регламенту
            'transferOfTheRegulation' => DB::scalar(
                "SELECT CASE WHEN lsp.f_dttoclnt <> '00.00.0000' THEN DATE_FORMAT(nextWorkDay(lsp.f_dttoclnt,
                             (CASE WHEN IFNULL((
                            SELECT f_srokotpr
                            FROM veda_dogs
                            WHERE f_id=lsp.f_dogid),0)>0 THEN (
                            SELECT f_srokotpr
                            FROM veda_dogs
                            WHERE f_id=lsp.f_dogid) ELSE 10 END)), '%d.%m.%Y') ELSE '00.00.0000' END
                            FROM veda_specs lsp
                            WHERE lsp.f_id=:id",
                ['id' => $id]
            ),
        ];

        // Виды оказываемых по заявке услуг
        $servicesRaw = DB::select(
            "SELECT
                            rp.itemcalcrp itemcalcrp,
                            rp.insum insum,
                            rp.outsum outsum,
                            (rp.insum-rp.outsum) restsum, faktsum invfaktsum, rp.profitsum profitsum,
                            rp.fesum fesum, rp.checked1,
                            rp.checked2,
                            rp.checked3, (rp.insum-rp.faktsum) saldo, rp.f_id
                            FROM(
                            SELECT (
                            SELECT f_name
                            FROM veda_spr
                            WHERE f_type=166 AND f_num=si.f_itemcalcrp) itemcalcrp, ROUND(CAST(SUM(get_paidsum(si.f_id)) AS DECIMAL(15,3)),2) insum,
                                   ROUND(CAST(SUM(get_expensessum(si.f_id)) AS DECIMAL(15,3)),2) outsum, ROUND(CAST(SUM(get_profit(si.f_id)) AS DECIMAL(15,3)),2) profitsum,
                                   ROUND(CAST(SUM(get_fesum(si.f_id)) AS DECIMAL(15,3)),2) fesum, ROUND(CAST(SUM(get_realizsum(si.f_id)) AS DECIMAL(15,3)),2) faktsum, CASE WHEN (
                            SELECT COUNT(*)
                            FROM veda_spec_invoices lsi
                            WHERE lsi.f_parenttype=2 AND lsi.f_specid=si.f_specid AND lsi.f_itemcalcrp=si.f_itemcalcrp AND lsi.f_bdrarticle>0)=
                             (
                            SELECT COUNT(*)
                            FROM veda_spec_invoices lsi
                            WHERE lsi.f_parenttype=2 AND lsi.f_specid=si.f_specid AND
                             lsi.f_itemcalcrp=si.f_itemcalcrp AND lsi.f_bdrarticle>0 AND lsi.f_checked1=1) THEN 'true' ELSE 'false' END AS checked1, CASE WHEN (
                            SELECT COUNT(*)
                            FROM veda_spec_invoices lsi
                            WHERE lsi.f_parenttype=2 AND lsi.f_specid=si.f_specid AND
                             lsi.f_itemcalcrp=si.f_itemcalcrp AND lsi.f_bdrarticle>0)=
                             (
                            SELECT COUNT(*)
                            FROM veda_spec_invoices lsi
                            WHERE lsi.f_parenttype=2 AND lsi.f_specid=si.f_specid AND
                             lsi.f_itemcalcrp=si.f_itemcalcrp AND lsi.f_bdrarticle>0 AND lsi.f_checked2=1) THEN 'true' ELSE 'false' END AS checked2, CASE WHEN (
                            SELECT COUNT(*)
                            FROM veda_spec_invoices lsi
                            WHERE lsi.f_parenttype=2 AND lsi.f_specid=si.f_specid AND
                             lsi.f_itemcalcrp=si.f_itemcalcrp AND lsi.f_bdrarticle>0)=
                             (
                            SELECT COUNT(*)
                            FROM veda_spec_invoices lsi
                            WHERE lsi.f_parenttype=2 AND lsi.f_specid=si.f_specid AND
                             lsi.f_itemcalcrp=si.f_itemcalcrp AND lsi.f_bdrarticle>0 AND lsi.f_checked3=1) THEN 'true' ELSE 'false' END AS checked3, si.f_id
                            FROM veda_spec_invoices si,veda_spr s86,veda_spr s85,veda_spr s84,veda_typeopers sit
                            WHERE s86.f_type=86 AND s85.f_type=85 AND s84.f_type=84 AND s86.f_num=si.f_bdrarticle AND s85.f_num=s86.f_uslint AND
                             s84.f_num=s85.f_dopprint AND si.f_bdrarticle>0 AND si.f_idoper=sit.f_id AND si.f_parenttype=2 AND si.f_outbuhperiod=0 AND si.f_specid>0 AND si.f_specid=:id
                            GROUP BY si.f_itemcalcrp) rp",
            ['id' => $id]
        );

        $services = [];

        foreach ($servicesRaw as $service) {
            $services[] = [
                // Вид услуги
                'service' => $service,

                // Подвид услуг
                'subService' => DB::select(
                    "SELECT si.f_specid,si.f_itemcalcrp, get_realizsum(ssi.f_id) faktsum,ssi.f_parenttype,ssi.f_specid,
                            ssi.f_orgid,ssi.f_contrid, ttsi.f_name name,ssi.f_sum amount,ssi.f_val, (
                                SELECT f_uslstr
                                FROM veda_spr
                                WHERE f_type=4 AND f_num=ssi.f_val) val, ssi.f_nds, (
                                SELECT f_name
                                FROM veda_spr
                                WHERE f_type=10 AND f_num=ssi.f_nds) nds, ssi.f_isvozm, (
                                SELECT f_uslstr
                                FROM veda_spr
                                WHERE f_type=2 AND f_num=ssi.f_isvozm) vozm, ROUND(CAST(get_paidsum(ssi.f_id) AS DECIMAL(15,3)),2) insum,
                                    ROUND(CAST(get_expensessum(ssi.f_id) AS DECIMAL(15,3)),2) outsum,
                                    (ROUND(CAST(get_paidsum(ssi.f_id) AS DECIMAL(15,3)),2)- ROUND(CAST(get_realizsum(ssi.f_id) AS DECIMAL(15,3)),2)) saldo,
                                    ROUND(CAST(get_profit(ssi.f_id) AS DECIMAL(15,3)),2) profitsum, ROUND(CAST(get_fesum(ssi.f_id) AS DECIMAL(15,3)),2) fesum, '' findocs, ssi.f_invcom, ssi.f_id
                            FROM veda_spec_invoices si,veda_spec_invoices ssi,veda_typeopers tsi,veda_typeopers ttsi
                            WHERE tsi.f_id=si.f_idoper AND si.f_id=:id AND ssi.f_specid=si.f_specid AND ttsi.f_id=ssi.f_idoper
                            AND ssi.f_parenttype=2 AND ssi.f_itemcalcrp=si.f_itemcalcrp AND ssi.f_bdrarticle>0 AND ssi.f_outbuhperiod=0",
                    ['id' => $service->f_id]
                ),
            ];
        }

        return ResponseJson::ok([
            'transportContainers' => $transportContainers,
            'application' => $application,
            'manager' => $manager,
            'accountant' => $accountant,
            'dateOf' => $dateOf,
            'services' => $services,
        ]);
    }

    public function showTransportContainerInfoByNum(string $num): JsonResponse
    {
        $item = DB::selectOne(
            "SELECT c.f_num,c.f_dtpor,c.f_customcleared, CASE WHEN c.f_customcleared=1 THEN 'true' ELSE 'false' END customcleared,
                         (
                        SELECT f_cname
                        FROM veda_clients
                        WHERE f_id=c.f_mlid) mlid,
                         (
                        SELECT f_name
                        FROM veda_spr
                        WHERE f_type=31 AND f_num=c.f_typesize) typesize,c.f_weight,
                         (
                        SELECT f_name
                        FROM veda_spr
                        WHERE f_type=37 AND f_num=c.f_status) STATUS,
                         '_' aktid, IFNULL(CONCAT(r.f_release_num, IFNULL(CONCAT(' - ', DATE_FORMAT(ro.f_dtfromchina,'%d.%m.%Y'))
                        ,''), IFNULL(CONCAT(' (',
                         (
                        SELECT COUNT(*)
                        FROM veda_release_objects
                        WHERE f_releaseid=r.f_id AND f_objtype=103),
                         ' КТК из ',r.f_ktkcnt
                        ,') ')
                        ,'')
                        )
                        ,'') release_num, IFNULL(r.f_id,0) rfid, IFNULL((
                        SELECT f_specid
                        FROM veda_ktk_hist
                        WHERE f_ktkid=c.f_id
                        ORDER BY f_id DESC
                        LIMIT 1),0) specid,
                         c.f_id
                        FROM veda_ktk c
                        LEFT JOIN veda_release_objects ro ON ro.f_objtype=103 AND ro.f_objid=c.f_id
                        LEFT JOIN veda_releases r ON r.f_id=ro.f_releaseid
                        WHERE c.f_num=:num",
            ['num' => $num]
        );

        return ResponseJson::ok($item);
    }
}
