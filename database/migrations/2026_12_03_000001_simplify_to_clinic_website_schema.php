<?php

use App\Support\WebsiteSettingsDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Safely evolve the schema for the simplified dynamic Clinic Website + Single Admin Panel
     * while preserving all existing clinic records.
     *
     * Every ALTER TABLE is split into a single atomic DDL statement per Schema::table() call
     * to guarantee full compatibility with TiDB MySQL (avoiding multi-schema-change errors).
     */
    public function up(): void
    {
        if (Schema::hasTable('doctors')) {
            if (! Schema::hasColumn('doctors', 'consultation_info')) {
                Schema::table('doctors', function (Blueprint $table): void {
                    $table->string('consultation_info', 255)->nullable()->after('consultation_fee');
                });
            }

            if (! Schema::hasColumn('doctors', 'sort_order')) {
                Schema::table('doctors', function (Blueprint $table): void {
                    $table->unsignedInteger('sort_order')->default(0)->after('is_active');
                });

                Schema::table('doctors', function (Blueprint $table): void {
                    $table->index('sort_order', 'doctors_sort_order_index');
                });
            }
        }

        if (Schema::hasTable('departments')) {
            $addedDepartmentSlug = false;

            if (! Schema::hasColumn('departments', 'slug')) {
                Schema::table('departments', function (Blueprint $table): void {
                    $table->string('slug', 160)->nullable()->after('name');
                });
                $addedDepartmentSlug = true;
            }

            if (! Schema::hasColumn('departments', 'icon')) {
                Schema::table('departments', function (Blueprint $table): void {
                    $table->string('icon', 80)->nullable()->after('specialization');
                });
            }

            if (! Schema::hasColumn('departments', 'image')) {
                Schema::table('departments', function (Blueprint $table): void {
                    $table->string('image', 255)->nullable()->after('icon');
                });
            }

            if (! Schema::hasColumn('departments', 'sort_order')) {
                Schema::table('departments', function (Blueprint $table): void {
                    $table->unsignedInteger('sort_order')->default(0)->after('is_active');
                });

                Schema::table('departments', function (Blueprint $table): void {
                    $table->index('sort_order', 'departments_sort_order_index');
                });
            }

            $departments = DB::table('departments')->whereNull('slug')->select(['id', 'name'])->get();
            foreach ($departments as $department) {
                $base = Str::slug((string) $department->name) ?: 'department-'.$department->id;
                $slug = $base;
                $suffix = 1;
                while (DB::table('departments')->where('slug', $slug)->where('id', '!=', $department->id)->exists()) {
                    $slug = $base.'-'.$suffix++;
                }
                DB::table('departments')->where('id', $department->id)->update(['slug' => $slug]);
            }

            if ($addedDepartmentSlug) {
                Schema::table('departments', function (Blueprint $table): void {
                    $table->unique('slug', 'departments_slug_unique');
                });
            }
        }

        if (Schema::hasTable('specializations')) {
            if (! Schema::hasColumn('specializations', 'icon')) {
                Schema::table('specializations', function (Blueprint $table): void {
                    $table->string('icon', 80)->nullable()->after('department_id');
                });
            }

            if (! Schema::hasColumn('specializations', 'image')) {
                Schema::table('specializations', function (Blueprint $table): void {
                    $table->string('image', 255)->nullable()->after('icon');
                });
            }

            if (! Schema::hasColumn('specializations', 'sort_order')) {
                Schema::table('specializations', function (Blueprint $table): void {
                    $table->unsignedInteger('sort_order')->default(0)->after('is_active');
                });

                Schema::table('specializations', function (Blueprint $table): void {
                    $table->index('sort_order', 'specializations_sort_order_index');
                });
            }
        }

        if (Schema::hasTable('services') && ! Schema::hasColumn('services', 'sort_order')) {
            Schema::table('services', function (Blueprint $table): void {
                $table->unsignedInteger('sort_order')->default(0)->after('is_active');
            });

            Schema::table('services', function (Blueprint $table): void {
                $table->index('sort_order', 'services_sort_order_index');
            });
        }

        if (Schema::hasTable('testimonials') && ! Schema::hasColumn('testimonials', 'sort_order')) {
            Schema::table('testimonials', function (Blueprint $table): void {
                $table->unsignedInteger('sort_order')->default(0)->after('is_active');
            });

            Schema::table('testimonials', function (Blueprint $table): void {
                $table->index('sort_order', 'testimonials_sort_order_index');
            });
        }

        if (Schema::hasTable('appointments') && ! Schema::hasColumn('appointments', 'preferred_time_label')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->string('preferred_time_label', 60)->nullable()->after('appointment_time');
            });
        }

        if (! Schema::hasTable('facilities')) {
            Schema::create('facilities', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 160);
                $table->string('slug', 180)->unique();
                $table->string('category', 100)->nullable()->index();
                $table->string('icon', 80)->nullable();
                $table->string('image', 255)->nullable();
                $table->string('short_description', 500);
                $table->longText('description')->nullable();
                $table->string('availability_info', 160)->nullable();
                $table->unsignedInteger('sort_order')->default(0)->index();
                $table->boolean('is_featured')->default(false)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('gallery_items')) {
            Schema::create('gallery_items', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 160);
                $table->string('category', 100)->nullable()->index();
                $table->string('image', 255);
                $table->string('caption', 500)->nullable();
                $table->string('alt_text', 180)->nullable();
                $table->unsignedInteger('sort_order')->default(0)->index();
                $table->boolean('is_featured')->default(false)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('website_settings')) {
            $now = now();
            $rows = array_map(
                static fn (array $item): array => array_merge($item, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]),
                WebsiteSettingsDefaults::definitions()
            );

            foreach (array_chunk($rows, 25) as $chunk) {
                DB::table('website_settings')->insertOrIgnore($chunk);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_items');
        Schema::dropIfExists('facilities');

        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'preferred_time_label')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->dropColumn('preferred_time_label');
            });
        }

        if (Schema::hasTable('testimonials') && Schema::hasColumn('testimonials', 'sort_order')) {
            Schema::table('testimonials', function (Blueprint $table): void {
                $table->dropIndex('testimonials_sort_order_index');
            });
            Schema::table('testimonials', function (Blueprint $table): void {
                $table->dropColumn('sort_order');
            });
        }

        if (Schema::hasTable('services') && Schema::hasColumn('services', 'sort_order')) {
            Schema::table('services', function (Blueprint $table): void {
                $table->dropIndex('services_sort_order_index');
            });
            Schema::table('services', function (Blueprint $table): void {
                $table->dropColumn('sort_order');
            });
        }

        if (Schema::hasTable('specializations')) {
            if (Schema::hasColumn('specializations', 'sort_order')) {
                Schema::table('specializations', function (Blueprint $table): void {
                    $table->dropIndex('specializations_sort_order_index');
                });
                Schema::table('specializations', function (Blueprint $table): void {
                    $table->dropColumn('sort_order');
                });
            }
            if (Schema::hasColumn('specializations', 'image')) {
                Schema::table('specializations', function (Blueprint $table): void {
                    $table->dropColumn('image');
                });
            }
            if (Schema::hasColumn('specializations', 'icon')) {
                Schema::table('specializations', function (Blueprint $table): void {
                    $table->dropColumn('icon');
                });
            }
        }

        if (Schema::hasTable('departments')) {
            if (Schema::hasColumn('departments', 'sort_order')) {
                Schema::table('departments', function (Blueprint $table): void {
                    $table->dropIndex('departments_sort_order_index');
                });
                Schema::table('departments', function (Blueprint $table): void {
                    $table->dropColumn('sort_order');
                });
            }
            if (Schema::hasColumn('departments', 'image')) {
                Schema::table('departments', function (Blueprint $table): void {
                    $table->dropColumn('image');
                });
            }
            if (Schema::hasColumn('departments', 'icon')) {
                Schema::table('departments', function (Blueprint $table): void {
                    $table->dropColumn('icon');
                });
            }
            if (Schema::hasColumn('departments', 'slug')) {
                Schema::table('departments', function (Blueprint $table): void {
                    $table->dropUnique('departments_slug_unique');
                });
                Schema::table('departments', function (Blueprint $table): void {
                    $table->dropColumn('slug');
                });
            }
        }

        if (Schema::hasTable('doctors')) {
            if (Schema::hasColumn('doctors', 'sort_order')) {
                Schema::table('doctors', function (Blueprint $table): void {
                    $table->dropIndex('doctors_sort_order_index');
                });
                Schema::table('doctors', function (Blueprint $table): void {
                    $table->dropColumn('sort_order');
                });
            }
            if (Schema::hasColumn('doctors', 'consultation_info')) {
                Schema::table('doctors', function (Blueprint $table): void {
                    $table->dropColumn('consultation_info');
                });
            }
        }
    }
};
