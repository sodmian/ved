<?php

namespace App\Order\Domain\Services;

use App\Order\Domain\Model\Entities\Container;
use App\Order\Domain\Model\Entities\ContainerRelease;
use App\Order\Domain\Model\Entities\CustomDeclaration;
use App\Order\Domain\Model\Entities\Invoice;
use App\Order\Domain\Model\Entities\InvoiceTransaction;
use App\Order\Domain\Model\Entities\SeaRoute;
use App\Order\Domain\Model\Order;
use App\Order\Domain\Model\ValueObjects\InvoiceTransactions;

final class OrderService
{
    // Коэффициенты переводов валют в итоге правильнее разместить в БД
    private const TRANSFER_RATES = ['RUB' => 1.01];

    public static function create(\stdClass $data): Order
    {
        $order = new Order(
            $data->spec_id,
            $data->dog_id,
            $data->manager_name,
            $data->spec_name,
            $data->spec_status,
            $data->spec_comment,
            $data->client_name,
            $data->product_name,
            false,
            $data->max_route_date,
            $data->spec_date_cargo_to_client,
            json_decode($data->sub_spec_name, true),
            $data->custom_arrive_min_date,
            $data->days_to_custom_arrive,
            $data->TF_spec_date_comment_TO,
        );

        $order->attachCustomDeclaration(new CustomDeclaration(
            $data->dt_id,
            $data->dt_status,
            $data->dt_send_date,
            $data->dt_realise_date,
            $data->f_dtprepcom
        ));

        $order->attachSeaRoute(
            new SeaRoute(
                $data->sea_route,
                $data->consignment,
                $data->ship_begin_date,
                $data->ship_end_date,
            )
        );

        if ($data->ktk && $containers = (array) json_decode($data->ktk)) {
            foreach ($containers as $container) {
                $order->attachContainer(new Container($container->id, $container->num));
            }
        }

        if ($data->ktk_release && $releases = (array) json_decode($data->ktk_release)) {
            foreach ($releases as $release) {
                $order->attachContainerRelease(new ContainerRelease($release->id, $release->num));
            }
        }

        $productInvoiceIds = [];
        if ($data->invoices && $items = (array) json_decode($data->invoices)) {
            foreach ($items as $item) {
                if ($item->is_freight) {
                    $order->changeHasFreight(true);
                }
                if ($item->is_product) {
                    $productInvoiceIds[] = $item->id;
                }
            }
        }

        $factPays = [];
        if ($data->fact_payes && $facts = (array) json_decode($data->fact_payes)) {
            foreach ($facts as $f) {
                if (!isset($factPays[$f->sheet_id])) {
                    $factPays[$f->sheet_id] = [];
                    $factPays[$f->sheet_id]['items'] = [];
                    $factPays[$f->sheet_id]['total_sum'] = 0;
                }

                if ('RUB' != $f->currency) {
                    $calcSum = $f->rate ? $f->sum / $f->rate : 0;
                } else {
                    $calcSum = $f->sum;
                }

                $factPays[$f->sheet_id]['total_sum'] += $calcSum;
                $factPays[$f->sheet_id]['items'][] = new InvoiceTransaction(
                    $f->id,
                    $f->sum ?? 0,
                    $calcSum,
                    (float) $f->rate,
                    $f->date,
                    $f->currency
                );
            }
        }

        if ($data->schets && $invoices = (array) json_decode($data->schets)) {
            foreach ($invoices as $invoice) {
                if ($invoice->parent_id > 0) {
                    continue;
                }

                $invoiceSumFact = $factPays[$invoice->id]['total_sum'] ?? 0;
                $invoiceTransactions = new InvoiceTransactions($factPays[$invoice->id]['items'] ?? []);

                // Закладываем коэффициент обмена валют
                $transferRate = empty(self::TRANSFER_RATES[$invoice->currency]) ?
                    self::TRANSFER_RATES['RUB'] : null;
                $invoiceSumWithTranferRate = $transferRate ? $invoice->sum * $transferRate : 0;

                $invoice = new Invoice(
                    $invoice->id,
                    $invoice->num,
                    $invoice->invoice_id,
                    $invoice->sum,
                    $invoiceSumWithTranferRate,
                    $invoiceSumFact,
                    $invoice->comment,
                    $invoice->currency,
                    $invoiceTransactions,
                );

                if (in_array($invoice->invoice_id, $productInvoiceIds)) {
                    $order->attachProductInvoice($invoice);
                } else {
                    $order->attachInvoice($invoice);
                }
            }
        }

        return $order;
    }
}
