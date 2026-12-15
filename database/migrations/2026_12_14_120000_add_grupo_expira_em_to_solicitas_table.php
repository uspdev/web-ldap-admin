<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Colunas novas são todas nullable para não afetar as solicitações já existentes.
     * Solicitações antigas (grupo null) continuam sendo revogadas do grupo fixo
     * LOCAL_ADMIN_GROUP_LDAP (ver Solicita::grupoLdap()).
     */
    public function up(): void
    {
        Schema::table('solicitas', function (Blueprint $table) {
            if (!Schema::hasColumn('solicitas', 'grupo')) {
                $table->string('grupo')->nullable();
            }
            if (!Schema::hasColumn('solicitas', 'expira_em')) {
                $table->timestamp('expira_em')->nullable();
            }
            if (!Schema::hasColumn('solicitas', 'revogado_em')) {
                $table->timestamp('revogado_em')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('solicitas', function (Blueprint $table) {
            $table->dropColumn(['grupo', 'expira_em', 'revogado_em']);
        });
    }
};
