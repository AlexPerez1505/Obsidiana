<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * El envío se liga al cliente registrado (no solo su nombre en texto) y
 * marca si se mandó a una dirección distinta a la que tiene el cliente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paqueteria_envios', function (Blueprint $table) {
            if (! Schema::hasColumn('paqueteria_envios', 'customer_id')) {
                $table->foreignId('customer_id')->nullable()->after('remision_folio')->constrained('clientes')->nullOnDelete();
            }
            if (! Schema::hasColumn('paqueteria_envios', 'direccion_alterna')) {
                $table->boolean('direccion_alterna')->default(false)->after('telefono_receptor');
            }
        });
    }

    public function down(): void
    {
        Schema::table('paqueteria_envios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn('direccion_alterna');
        });
    }
};
