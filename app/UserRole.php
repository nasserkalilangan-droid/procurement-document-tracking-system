<?php

namespace App;

enum UserRole
{
    case Administrator;
    case EndUser;
    case Receiving;
    case Procurement;
    case BacTwg;
    case Approver;
    case SupplyRecords;

    public function value(): string
    {
        return match ($this) {
            self::Administrator => 'administrator',
            self::EndUser => 'end_user',
            self::Receiving => 'receiving',
            self::Procurement => 'procurement',
            self::BacTwg => 'bac_twg',
            self::Approver => 'approver',
            self::SupplyRecords => 'supply_records',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::EndUser => 'End-user office',
            self::Receiving => 'Receiving personnel',
            self::Procurement => 'Procurement personnel',
            self::BacTwg => 'BAC / TWG',
            self::Approver => 'Approver',
            self::SupplyRecords => 'Supply / Records',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $role) {
            $options[$role->value()] = $role->label();
        }

        return $options;
    }
}
