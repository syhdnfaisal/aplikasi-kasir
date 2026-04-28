<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2) // 2 kolom
                    ->schema([
                        TextEntry::make('customer.name')
                            ->label('Customer Name'),

                        TextEntry::make('date')
                            ->date(),
                    ]),

                TextEntry::make('total_price')
                    ->money('IDR')
                    ->size('lg')
                    ->weight('bold'),

                TextEntry::make('discount')
                    ->label('Discount')
                    ->numeric()
                    ->suffix('%'),

                TextEntry::make('total_payment')
                    ->label('Total Payment')
                    ->money('IDR')
                    ->size('lg')
                    ->weight('bold'), // 👉 rata kanan
                // TextEntry::make('created_at')
                //     ->dateTime()
                //     ->placeholder('-'),
                // TextEntry::make('updated_at')
                //     ->dateTime()
                //     ->placeholder('-'),
            ]);
    }
}
