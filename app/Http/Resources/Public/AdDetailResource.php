<?php

declare(strict_types=1);

namespace App\Http\Resources\Public;

use App\Helpers\StorageUrlHelper;
use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdDetailResource extends JsonResource
{
    /**
     * Transform public ad details without leaking private owner/verification attributes.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $ad = $this->resource;

        $vendor = $ad->relationLoaded('vendorProfile') && $ad->vendorProfile
            ? (new VendorProfileResource($ad->vendorProfile, includeWorkContact: false))->toArray($request)
            : null;
        $finishingValue = $ad->finishing_type instanceof BackedEnum
            ? $ad->finishing_type->value
            : $ad->finishing_type;
        $isFurnished = in_array($finishingValue, ['furnished', 'furnished_modern', 'furnished_classic'], true)
            ? true
            : ($ad->is_furnished !== null ? (bool) $ad->is_furnished : null);

        return [
            'id' => $ad->id,
            'user_id' => $ad->user_id,
            'vendor_profile_id' => $ad->vendor_profile_id,
            'marketplace_id' => $ad->marketplace_id,
            'category_id' => $ad->category_id,
            'area_id' => $ad->area_id,
            'title' => $ad->title,
            'share_slug' => $ad->share_slug,
            'description' => $ad->description,
            'price' => $ad->price,
            'weekly_price' => $ad->weekly_price,
            'price_unit' => $ad->price_unit,
            'is_featured' => (bool) $ad->is_featured,
            'ownership_verified' => (bool) $ad->ownership_verified,
            'is_verified_listing' => (bool) $ad->is_verified_listing,
            'verified_listing_at' => $ad->verified_listing_at?->toISOString(),
            'availability_status' => $ad->availability_status instanceof BackedEnum
                ? $ad->availability_status->value
                : $ad->availability_status,
            'availability_updated_at' => $ad->availability_updated_at?->toISOString(),
            'last_availability_confirmed_at' => $ad->last_availability_confirmed_at?->toISOString(),
            'is_for_expats' => (bool) $ad->is_for_expats,
            'is_for_students' => (bool) $ad->is_for_students,
            'is_b2b_ready' => (bool) $ad->is_b2b_ready,
            'property_type' => $ad->property_type instanceof BackedEnum
                ? $ad->property_type->value
                : $ad->property_type,
            'bedrooms_count' => $ad->bedrooms_count,
            'bathrooms_count' => $ad->bathrooms_count,
            'area_sqm' => $ad->area_sqm,
            'finishing_type' => $finishingValue,
            'is_furnished' => $isFurnished,
            'available_from' => $ad->available_from,
            'min_rental_months' => $ad->min_rental_months,
            'pets_allowed' => (bool) $ad->pets_allowed,
            'has_parking' => (bool) $ad->has_parking,
            'virtual_tour_url' => $ad->virtual_tour_url,
            'views_count' => $ad->views_count,
            'created_at' => $ad->created_at?->toISOString(),
            'updated_at' => $ad->updated_at?->toISOString(),
            'images' => $ad->relationLoaded('images')
                ? $ad->images->map(static fn (object $img): array => [
                    'id' => $img->id,
                    'ad_id' => $img->ad_id,
                    'path' => $img->path,
                    'url' => $img->url,
                    'is_main' => (bool) $img->is_main,
                    'sort_order' => $img->sort_order,
                ])->values()->all()
                : [],
            'area' => $ad->relationLoaded('area') && $ad->area
                ? [
                    'id' => $ad->area->id,
                    'name' => $ad->area->name,
                    'city_id' => $ad->area->city_id,
                    'city' => $ad->area->relationLoaded('city') && $ad->area->city
                        ? [
                            'id' => $ad->area->city->id,
                            'name' => $ad->area->city->name,
                        ]
                        : null,
                ]
                : null,
            'category' => $ad->relationLoaded('category') && $ad->category
                ? [
                    'id' => $ad->category->id,
                    'name' => $ad->category->name,
                    'slug' => $ad->category->slug,
                    'parent_id' => $ad->category->parent_id,
                    'parent' => $ad->category->relationLoaded('parent') && $ad->category->parent
                        ? [
                            'id' => $ad->category->parent->id,
                            'name' => $ad->category->parent->name,
                            'slug' => $ad->category->parent->slug,
                        ]
                        : null,
                ]
                : null,
            'marketplace' => $ad->relationLoaded('marketplace') && $ad->marketplace
                ? [
                    'id' => $ad->marketplace->id,
                    'name' => $ad->marketplace->name,
                    'slug' => $ad->marketplace->slug,
                ]
                : null,
            'amenities' => $ad->relationLoaded('amenities')
                ? $ad->amenities->map(static fn (object $am): array => [
                    'id' => $am->id,
                    'marketplace_id' => $am->marketplace_id,
                    'name' => $am->name,
                    'icon' => StorageUrlHelper::url($am->icon ?? null),
                ])->values()->all()
                : [],
            'field_values' => $ad->relationLoaded('fieldValues')
                ? $ad->fieldValues->map(static fn (object $fv): array => [
                    'id' => $fv->id,
                    'ad_id' => $fv->ad_id,
                    'field_id' => $fv->field_id,
                    'value' => $fv->value,
                    'field' => $fv->relationLoaded('field') && $fv->field
                        ? [
                            'id' => $fv->field->id,
                            'marketplace_id' => $fv->field->marketplace_id,
                            'key' => $fv->field->key,
                            'name' => $fv->field->name,
                            'type' => $fv->field->type,
                        ]
                        : null,
                ])->values()->all()
                : [],
            'vendor_profile' => $vendor,
            'user' => $ad->relationLoaded('user') && $ad->user
                ? [
                    'id' => $ad->user->id,
                    'name' => $ad->user->name,
                    'avatar_url' => $ad->user->avatar_url,
                    'created_at' => $ad->user->created_at?->toISOString(),
                ]
                : null,
            'reviews' => $ad->relationLoaded('reviews')
                ? $ad->reviews->map(static fn (object $rev): array => [
                    'id' => $rev->id,
                    'reviewer_id' => $rev->reviewer_id,
                    'rating' => $rev->rating,
                    'comment' => $rev->comment,
                    'is_verified_deal' => (bool) ($rev->is_verified_deal ?? false),
                    'is_verified_interaction' => (bool) ($rev->is_verified_interaction ?? false),
                    'created_at' => $rev->created_at?->toISOString(),
                    'reviewer' => $rev->relationLoaded('reviewer') && $rev->reviewer
                        ? [
                            'id' => $rev->reviewer->id,
                            'name' => $rev->reviewer->name,
                            'avatar_url' => $rev->reviewer->avatar_url,
                        ]
                        : null,
                ])->values()->all()
                : [],
        ];
    }
}
