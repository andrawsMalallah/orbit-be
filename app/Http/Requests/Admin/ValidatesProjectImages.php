<?php

namespace App\Http\Requests\Admin;

/** The picture fields shared by creating and updating a project. */
trait ValidatesProjectImages
{
    /** @return array<string, mixed> */
    private function imageRules(): array
    {
        $pictureRules = ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'];

        return [
            'thumbnail' => $pictureRules,
            'cover_image' => $pictureRules,
            'remove_thumbnail' => ['boolean'],
            'remove_cover_image' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    private function imageMessages(): array
    {
        $messages = [];

        foreach (['thumbnail', 'cover_image'] as $field) {
            $messages["{$field}.image"] = 'Choose a JPG, PNG, GIF or WebP picture.';
            $messages["{$field}.mimes"] = 'Choose a JPG, PNG, GIF or WebP picture.';
            $messages["{$field}.max"] = 'Pictures can be up to 5 MB.';
            // PHP itself refuses the file when it is over the server's upload limit.
            $messages["{$field}.uploaded"] = 'The upload failed. Pictures can be up to 5 MB.';
        }

        return $messages;
    }
}
