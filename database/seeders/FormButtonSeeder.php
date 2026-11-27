<?php

namespace Database\Seeders;

use App\Models\FormButton;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FormButtonSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $buttons = [
            ['formButtonID' => 1, 'formButtonName' => 'List', 'buttonIDName' => 'list_form'],
            ['formButtonID' => 2, 'formButtonName' => 'Add', 'buttonIDName' => 'add_form'],
            ['formButtonID' => 3, 'formButtonName' => 'View', 'buttonIDName' => 'view_form'],
            ['formButtonID' => 4, 'formButtonName' => 'Edit', 'buttonIDName' => 'edit_form'],
            ['formButtonID' => 5, 'formButtonName' => 'Delete', 'buttonIDName' => 'delete_form'],
            ['formButtonID' => 7, 'formButtonName' => 'Export', 'buttonIDName' => 'export'],
        ];

        foreach ($buttons as $button) {
            FormButton::updateOrCreate(
                ['formButtonID' => $button['formButtonID']],
                $button + ['status' => 1],
            );
        }
    }
}
