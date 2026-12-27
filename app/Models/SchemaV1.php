<?php

namespace App\Models;

// Immutable schema used by the first migration.
trait SchemaV1
{
    const FIELDS = [
        'profile' => 'name! owner! logo:image address! state! district! pin! phone! email! description:text hours maps:url facebook:url instagram:url show_owner:bool show_contact:bool show_address:bool',
        'licences' => 'name! number! type! authority issued:date expires:date! document:file status:review visible:bool',
        'pharmacists' => 'name! photo:image registration! authority! qualification! valid_until:date visible:bool',
        'categories' => 'name!',
        'medicines' => 'name! brand generic composition manufacturer category_id:categories! image:image description:text dosage_form strength prescription:rx! mrp:money visible:bool active:bool featured:bool',
        'batches' => 'medicine_id:medicines! number! manufacturer manufactured:date! expires:date! purchased:int! cost:money! mrp:money!',
        'transactions' => 'batch_id:batches! change:signed! balance:int! reason!',
        'website' => 'name! favicon:image availability:bool prices:bool',
        'theme' => 'name:design!',
        'pages' => 'slug! description:text!',
        'seo' => 'description:text social_title social_description:text social_image:image',
        'media' => 'name! image:image!',
        'system' => 'threshold:int! timezone! public_url:url!',
        'activity' => 'name! details:text',
    ];

    public static function fields($table)
    {
        $fields = [];
        foreach (explode(' ', self::FIELDS[$table]) as $spec) {
            [$key,$type] = array_pad(explode(':', trim($spec, '!')), 2, 'string');
            $fields[$key] = [$type, str_ends_with($spec, '!')];
        }

        return $fields;
    }
}
