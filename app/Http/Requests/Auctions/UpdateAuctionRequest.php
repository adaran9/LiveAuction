<?php

namespace App\Http\Requests\Auctions;

/**
 * Same fields as creating; photos are optional (the service checks the 1-12 total).
 */
class UpdateAuctionRequest extends StoreAuctionRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'images' => ['nullable', 'array', 'max:12'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
        ];
    }

    /**
     * @return list<int>
     */
    public function removeImageIds(): array
    {
        return array_values(array_map(intval(...), (array) $this->input('remove_images', [])));
    }
}
