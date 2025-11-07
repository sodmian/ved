<?php

namespace App\Order\Domain\Model;

use App\Common\Domain\AggregateRoot;
use App\Order\Domain\Model\Entities\Container;
use App\Order\Domain\Model\Entities\ContainerRelease;
use App\Order\Domain\Model\Entities\CustomDeclaration;
use App\Order\Domain\Model\Entities\Invoice;
use App\Order\Domain\Model\Entities\SeaRoute;
use App\Order\Domain\Model\ValueObjects\ContainerReleases;
use App\Order\Domain\Model\ValueObjects\Containers;
use App\Order\Domain\Model\ValueObjects\Invoices;

class Order extends AggregateRoot
{
    public ?Invoices $invoices;

    public ?Invoices $productInvoices;

    public ?ContainerReleases $containerReleases;

    public ?Containers $containers;

    public ?CustomDeclaration $customDeclaration;

    public ?SeaRoute $seaRoute;

    public function __construct(
        public readonly ?int $spec_id,
        public readonly ?int $dog_id,
        public readonly ?string $manager_name,
        public readonly ?string $spec_name,
        public readonly ?string $spec_status,
        public readonly ?string $spec_comment,
        public readonly ?string $client_name,
        public readonly ?string $product_name,
        public ?bool $has_freight,
        public readonly ?string $max_route_date,
        public readonly ?string $spec_date_cargo_to_client,
        public readonly ?array $sub_spec_name,
        public readonly ?string $custom_arrive_min_date,
        public readonly ?int $days_to_custom_arrive,
        public readonly ?string $TF_spec_date_comment_TO,
    ) {
        $this->containers = new Containers();
        $this->customDeclaration = new CustomDeclaration();
        $this->seaRoute = new SeaRoute();
        $this->invoices = new Invoices();
        $this->productInvoices = new Invoices();
        $this->containerReleases = new ContainerReleases();
    }

    public function toArray(): array
    {
        return [
            'spec_id' => $this->spec_id,
            'dog_id' => $this->dog_id,
            'manager_name' => $this->manager_name,
            'spec_name' => $this->spec_name,
            'spec_status' => $this->spec_status,
            'spec_comment' => $this->spec_comment,
            'client_name' => $this->client_name,
            'product_name' => $this->product_name,
            'has_freight' => $this->has_freight,
            'max_route_date' => $this->max_route_date,
            'custom_declaration' => $this->customDeclaration,
            'sea_route' => $this->seaRoute,
            'invoices' => $this->invoices,
            'container_releases' => $this->containerReleases,
            'containers' => $this->containers,
            'product_invoices' => $this->productInvoices,
            'spec_date_cargo_to_client' => $this->spec_date_cargo_to_client,
            'sub_spec_name' => $this->sub_spec_name,
            'custom_arrive_min_date' => $this->custom_arrive_min_date,
            'days_to_custom_arrive' => $this->days_to_custom_arrive,
            'TF_spec_date_comment_TO' => $this->TF_spec_date_comment_TO,
        ];
    }

    public function attachCustomDeclaration(CustomDeclaration $customDeclaration): void
    {
        $this->customDeclaration = $customDeclaration;
    }

    public function attachSeaRoute(SeaRoute $seaRoute): void
    {
        $this->seaRoute = $seaRoute;
    }

    public function attachContainer(Container $container): void
    {
        $this->containers->add($container);
    }

    public function attachContainerRelease(ContainerRelease $release): void
    {
        $this->containerReleases->add($release);
    }

    public function attachInvoice(Invoice $invoice): void
    {
        $this->invoices->add($invoice);
    }

    public function attachProductInvoice(Invoice $invoice): void
    {
        $this->productInvoices->add($invoice);
    }

    public function changeHasFreight(bool $v): void
    {
        $this->has_freight = $v;
    }
}
