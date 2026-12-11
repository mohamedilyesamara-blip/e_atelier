<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The 69 wilayas of Algeria, numbered as in law 26-06 of 4 April 2026 (JO n° 25),
     * which created wilayas 59 to 69 and left 1 to 58 unchanged.
     */
    private const WILAYAS = [
        1 => 'Adrar', 2 => 'Chlef', 3 => 'Laghouat', 4 => 'Oum El Bouaghi', 5 => 'Batna',
        6 => 'Béjaïa', 7 => 'Biskra', 8 => 'Béchar', 9 => 'Blida', 10 => 'Bouira',
        11 => 'Tamanrasset', 12 => 'Tébessa', 13 => 'Tlemcen', 14 => 'Tiaret', 15 => 'Tizi Ouzou',
        16 => 'Alger', 17 => 'Djelfa', 18 => 'Jijel', 19 => 'Sétif', 20 => 'Saïda',
        21 => 'Skikda', 22 => 'Sidi Bel Abbès', 23 => 'Annaba', 24 => 'Guelma', 25 => 'Constantine',
        26 => 'Médéa', 27 => 'Mostaganem', 28 => 'M’Sila', 29 => 'Mascara', 30 => 'Ouargla',
        31 => 'Oran', 32 => 'El Bayadh', 33 => 'Illizi', 34 => 'Bordj Bou Arréridj', 35 => 'Boumerdès',
        36 => 'El Tarf', 37 => 'Tindouf', 38 => 'Tissemsilt', 39 => 'El Oued', 40 => 'Khenchela',
        41 => 'Souk Ahras', 42 => 'Tipaza', 43 => 'Mila', 44 => 'Aïn Defla', 45 => 'Naâma',
        46 => 'Aïn Témouchent', 47 => 'Ghardaïa', 48 => 'Relizane', 49 => 'Timimoun', 50 => 'Bordj Badji Mokhtar',
        51 => 'Ouled Djellal', 52 => 'Béni Abbès', 53 => 'In Salah', 54 => 'In Guezzam', 55 => 'Touggourt',
        56 => 'Djanet', 57 => 'El M’Ghair', 58 => 'El Meniaa', 59 => 'Aflou', 60 => 'Barika',
        61 => 'El Kantara', 62 => 'Bir El Ater', 63 => 'El Aricha', 64 => 'Ksar Chellala', 65 => 'Aïn Oussera',
        66 => 'Messaad', 67 => 'Ksar El Boukhari', 68 => 'Bou Saâda', 69 => 'El Abiodh Sidi Cheikh',
    ];

    public function up(): void
    {
        Schema::create('wilayas', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('code')->unique();
            $table->string('name', 60);
            // Null while the shop has not set a price yet: delivery is then quoted by phone.
            $table->decimal('delivery_price', 10, 2)->nullable();
            $table->boolean('delivers')->default(true);
            $table->timestamps();
        });

        // The list is part of the schema: it must exist in production without running seeders.
        DB::table('wilayas')->insert(array_map(
            fn (int $code, string $name): array => [
                'code' => $code,
                'name' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            array_keys(self::WILAYAS),
            self::WILAYAS,
        ));

        Schema::table('orders', function (Blueprint $table) {
            $table->text('address')->nullable()->change();
            $table->foreignId('wilaya_id')->nullable()->after('address')->constrained()->nullOnDelete();
            // Snapshots, so renaming a wilaya or changing its price never alters a past order.
            $table->string('wilaya_name', 80)->nullable()->after('wilaya_id');
            $table->string('commune', 100)->nullable()->after('wilaya_name');
            $table->decimal('delivery_price', 10, 2)->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('wilaya_id');
            $table->dropColumn(['wilaya_name', 'commune', 'delivery_price']);
        });

        Schema::dropIfExists('wilayas');
    }
};
