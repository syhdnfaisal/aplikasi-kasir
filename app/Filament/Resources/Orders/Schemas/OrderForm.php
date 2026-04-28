<?php

namespace App\Filament\Resources\Orders\Schemas;

// use Filament\Forms\Components\DatePicker;

use App\Models\Customer;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DateTimePicker::make('date')
                    ->default(now())
                    ->required()
                    ->disabled()
                    ->hiddenLabel()
                    ->dehydrated()
                    ->prefix('Date:')
                    ->columnSpanFull(),

                Group::make()
                    ->schema([
                        // Section::make()
                        //     ->description('Customer Information')
                        //     ->schema([
                        //         Select::make('customer_id')
                        //             ->placeholder('Select customer...')
                        //             ->relationship('customer', 'name')
                        //             ->label('Name')
                        //             ->searchable()
                        //             // ->preload() // load data awal (optional)
                        //             // ->required()
                        //             ->reactive()
                        //             ->disabled()
                        //             ->afterStateUpdated(function ($state, Set $set) {
                        //                 $customer = Customer::find($state);
                        //                 $set('phone', $customer->phone ?? null);
                        //                 $set('address', $customer->address ?? null);
                        //             }),
                        //         Placeholder::make('phone')
                        //             ->content(fn(Get $get) => Customer::find($get('customer_id'))?->phone ?? '-'),
                        //         Placeholder::make('address')
                        //             ->content(fn(Get $get) => Customer::find($get('customer_id'))?->address ?? '-'),
                        //     ])
                        //     ->columns(3)
                        //     ->columnSpanFull(),

                        Section::make()
                            ->description('Order Details')
                            ->schema([
                                Repeater::make('orderdetail')
                                    ->relationship()
                                    ->schema([
                                        Select::make('product_id')
                                            ->placeholder('Select Product')
                                            ->relationship('product', 'name', modifyQueryUsing: fn($query) => $query->where('is_active', true))
                                            ->searchable()
                                            ->preload() // load data awal (optional)
                                            ->required()
                                            ->reactive()
                                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                                $product = Product::find($state);
                                                $price = $product->price ?? 0;
                                                $set('price', $price);
                                                $qty = $get('qty') ?? 1;
                                                $set('qty', $qty);
                                                $subtotal = $price * $qty;
                                                $set('subtotal', $subtotal);

                                                // Perhitungan Total Price
                                                $items = $get('../../orderdetail') ?? [];
                                                $total = collect($items)->sum(fn($item) => $item['subtotal'] ?? 0);
                                                $set('../../total_price', $total);

                                                // Perhitungan Discount
                                                $discount = $get('../../discount');
                                                $discount_amount = $total * $discount / 100;
                                                $set('../../discount_amount', $discount_amount);
                                                $set('../../total_payment', $total - $discount_amount);
                                            })
                                            ->afterStateUpdated(fn($state, $set) =>
                                            $set('unit', Product::find($state)?->unit ?? '-'))
                                            ->columnSpanFull(),
                                        TextInput::make('unit')
                                            ->readOnly()
                                            ->afterStateHydrated(function ($set, Get $get) {
                                                $product = Product::find($get('product_id'));
                                                $set('unit', $product?->unit ?? '-');
                                            }),
                                        TextInput::make('qty')
                                            ->numeric()
                                            ->default(1)
                                            ->reactive()
                                            ->minValue(1)
                                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                                $price = $get('price') ?? 0;
                                                $set('subtotal', $price * $state);

                                                $items = $get('../../orderdetail') ?? [];
                                                $total = collect($items)->sum(fn($item) => $item['subtotal'] ?? 0);
                                                $set('../../total_price', $total);

                                                // Perhitungan Discount
                                                $discount = $get('../../discount');
                                                $discount_amount = $total * $discount / 100;
                                                $set('../../discount_amount', $discount_amount);
                                                $set('../../total_payment', $total - $discount_amount);
                                            }),
                                        TextInput::make('subtotal')
                                            ->readOnly()
                                            ->numeric()
                                            ->default(0)
                                            ->prefix('IDR')
                                    ])->columns(4)
                                    ->hiddenLabel()
                                    ->columnSpanFull()
                                    ->addAction(
                                        fn(Action $action) => $action
                                            ->label('Add Product')
                                            ->color('primary')
                                            ->icon('heroicon-o-plus')
                                    ),
                            ])->columns(3)
                            ->columnSpanFull(),

                    ])->columnSpan(2),

                Section::make()
                    ->description('Payment Information')
                    ->schema([
                        Select::make('status')
                            ->options([
                                'New' => 'New',
                                'Processing' => 'Processing',
                                'Cancel' => 'Cancel',
                                'Completed' => 'Completed',
                            ])->default('New')
                            ->columnSpanFull(),
                        TextInput::make('total_price')
                            ->required()
                            ->default(0)
                            ->readOnly()
                            ->numeric()
                            ->prefix('IDR')
                            ->columnSpanFull(),
                        TextInput::make('discount')
                            ->columnSpan(2)
                            ->numeric()
                            ->default(0)
                            ->reactive()
                            ->minValue(0)
                            ->maxValue(100)
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                $discount = floatval($state) ?? 0;
                                $total_price = $get('total_price') ?? 0;
                                $discount_amount = $total_price * $discount / 100;
                                $set('discount_amount', $discount_amount);
                                $set('total_payment', $total_price - $discount_amount);
                            })
                            ->suffix('%'),
                        TextInput::make('discount_amount')
                            ->readOnly()
                            ->columnSpan(2)
                            ->default(0)
                            ->prefix('IDR'),
                        TextInput::make('total_payment')
                            ->columnSpanFull()
                            ->readOnly()
                            ->default(0)
                            ->prefix('IDR'),
                        Select::make('payment_method')
                            ->columnSpan(2)
                            ->options([
                                'Cash' => 'Cash',
                                'Qris' => 'Qris',
                                'Credit' => 'Credit',
                                'Debit' => 'Cash',
                            ])->default('Cash'),
                        Select::make('payment_status')
                            ->columnSpan(2)
                            ->options([
                                'Unpaid' => 'Unpaid',
                                'Paid' => 'Paid',
                            ])->default('Unpaid')
                    ])->columnSpan(1)
                    ->columns(4),
            ])->columns(3);
    }
}
