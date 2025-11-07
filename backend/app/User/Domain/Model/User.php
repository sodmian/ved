<?php

declare(strict_types=1);

namespace App\User\Domain\Model;

use App\Common\Domain\AggregateRoot;
use App\User\Domain\Model\ValueObjects\Avatar;
use App\User\Domain\Model\ValueObjects\Email;
use App\User\Domain\Model\ValueObjects\Name;

/**
 * @property int    $id
 * @property Name   $name
 * @property Email  $email
 * @property Avatar $avatar
 * @property bool   $is_admin
 * @property bool   $is_active
 */
class User extends AggregateRoot
{
    public function __construct(
        public readonly ?int $id,
        public readonly Name $name,
        public readonly Email $email,
        public ?Avatar $avatar = null,
        public readonly bool $is_admin = false,
        public readonly bool $is_active = true,
    ) {
    }

    public function setAvatar($binaryData, $filename): void
    {
        $this->avatar = new Avatar(
            binary_data: $binaryData,
            filename: $filename,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar' => $this->avatar->binary_data ?? null,
            'is_admin' => $this->is_admin,
            'is_active' => $this->is_active,
        ];
    }
}
