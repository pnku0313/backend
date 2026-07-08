<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductSize;
use App\Http\Resources\ProductDetailCollection;
use App\Http\Resources\ProductColorDetailCollection;
use App\Http\Resources\ProductSizeDetailCollection;

class OrderDetailCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($data) {
                return [
                    'id'              => $data->id,
                    'order_id'        => $data->order_id,
                    'product_id'      => $data->product_id,
                    'color_id'        => $data->color_id,
                    'size_id'         => $data->size_id,
                    'payment_id'      => $data->payment_id,
                    'price'           => $data->price,
                    'sub_total'       => $data->sub_total,
                    'tax'             => $data->tax,
                    'quantity'        => $data->quantity,
                    'payment_status'  => $data->payment_status,
                    'transaction_id'  => $data->transaction_id,
                    'customer_id'     => $data->customer_id,
                    'payment_type'    => $data->payment_type,
                    'delivery_status' => $data->delivery_status,
                    'billing_address' => $data->billing_address,
                    'status'          => $data->status,
                    'created'         => $data->created,
                    'card_expire'     => $data->card_expire,
                    'card_name'       => $data->card_name,
                    'card_email'      => $data->card_email,
                    'remarks'         => $data->remarks,
                    'products'        => $this->product($data->product_id),
                    'colors'          => $this->colors($data->color_id),
                    'sizes'           => $this->sizes($data->size_id),
                ];
            }),
        ];
    }

    protected function product($id)
    {
        return new ProductDetailCollection(Product::where('id', $id)->get());
    }

    protected function colors($id)
    {
        return new ProductColorDetailCollection(ProductColor::where('id', $id)->get());
    }

    protected function sizes($id)
    {
        return new ProductSizeDetailCollection(ProductSize::where('id', $id)->get());
    }

    public function with($request)
    {
        return [
            'success' => true,
            'status'  => 200,
        ];
    }
}
