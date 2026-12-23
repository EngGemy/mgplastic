<?php

use App\Support\InvoiceReturnRouting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        InvoiceReturnRouting::reassignFactoryRecipientsToWarehouse();
    }

    public function down(): void
    {
        // Historical factory recipient ids are not restored.
    }
};
