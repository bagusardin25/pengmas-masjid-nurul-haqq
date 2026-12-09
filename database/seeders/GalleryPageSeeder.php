<?php

namespace Database\Seeders;

use App\Enums\PublicationStatus;
use App\Models\Article;
use App\Models\GalleryAlbum;
use App\Models\GalleryCategory;
use App\Models\GalleryVideo;
use App\Services\MediaUploader;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Album galeri dari dokumentasi asli masjid (folder "Data Masjid", diperkecil ke 1600 px dan
 * metadata/lokasi GPS-nya dibuang, disimpan di database/seeders/images/galeri), ditambah
 * data teks video kajian & artikel yang disinkronkan dari database produksi (tanpa file storage unggahan).
 */
class GalleryPageSeeder extends Seeder
{
    /** Album dan artikel contoh dari tahap desain yang diganti data asli. */
    private const DEMO_ALBUM_SLUGS = ['kajian-rutin', 'sholat-berjamaah', 'belajar-tpq', 'pengajian-ahad-malam'];

    private const DEMO_ARTICLE_SLUGS = ['adab-menuntut-ilmu', 'gotong-royong-memakmurkan-masjid'];

    public function run(): void
    {
        $this->removeDemoContent();

        $uploader = app(MediaUploader::class);
        $categoryIds = GalleryCategory::query()->pluck('id', 'slug');
        $sourceDir = database_path('seeders/images/galeri');

        $albums = [
            [
                'slug' => 'silaturahmi-pengurus-yayasan-dan-takmir',
                'title' => 'Silaturahmi Pengurus Yayasan Nurul Haqq dengan Takmir',
                'category' => 'kegiatan-masjid',
                'description' => 'Pertemuan silaturahmi pengurus Yayasan Nurul Haqq bersama Takmir Masjid Nurul Haqq di ruang utama masjid.',
                'date' => '2026-02-02',
                'location' => 'Ruang utama Masjid Nurul Haqq',
                'cover' => 'silaturahmi-pengurus-1.jpg',
                'photos' => [
                    'silaturahmi-pengurus-1.jpg' => 'Foto bersama pengurus Yayasan Nurul Haqq dan Takmir Masjid Nurul Haqq',
                    'silaturahmi-pengurus-2.jpg' => null,
                    'silaturahmi-pengurus-3.jpg' => null,
                ],
            ],
            [
                'slug' => 'safari-dakwah-isra-miraj-1446-h',
                'title' => "Safari Dakwah Peringatan Isra Mi'raj 1446 H",
                'category' => 'hari-besar-islam',
                'description' => "Safari dakwah memperingati Isra Mi'raj Nabi Muhammad ﷺ sekaligus menyambut Ramadhan 1446 H.",
                'date' => '2025-01-31',
                'location' => 'Halaman Masjid Nurul Haqq',
                'cover' => 'safari-dakwah-isra-miraj-2.jpg',
                'photos' => [
                    'safari-dakwah-isra-miraj-1.jpg' => "Warga di depan spanduk Safari Dakwah Isra Mi'raj 1446 H",
                    'safari-dakwah-isra-miraj-2.jpg' => "Panitia berfoto di depan spanduk Peringatan Isra Mi'raj dan menyambut Ramadhan",
                ],
            ],
            [
                'slug' => 'masjid-nurul-haqq',
                'title' => 'Masjid Nurul Haqq',
                'category' => 'masjid-fasilitas',
                'description' => 'Bangunan Masjid Nurul Haqq di Perumahan Griya Taman Asri, Tawangsari. Dibangun 13 Juni 2010 dan diresmikan 15 April 2018.',
                'date' => null,
                'location' => 'Griya Taman Asri Blok FF 08-09, Tawangsari',
                'cover' => 'masjid-tampak-depan-malam.jpg',
                'photos' => [
                    'masjid-tampak-depan-malam.jpg' => 'Tampak depan Masjid Nurul Haqq pada malam hari',
                    'prasasti-peresmian-masjid.jpg' => 'Prasasti: dibangun 1 Rajab 1431 H / 13 Juni 2010 M, diresmikan 28 Rajab 1439 H / 15 April 2018 M',
                ],
            ],
            [
                'slug' => 'kajian-dan-thalabul-ilmi',
                'title' => 'Kajian & Thalabul Ilmi',
                'category' => 'kajian-pengajian',
                'description' => 'Pengajian jamaah dan jadwal kajian rutin di Masjid Nurul Haqq yang terbuka untuk umum.',
                'date' => null,
                'location' => 'Masjid Nurul Haqq',
                'cover' => 'pengajian-jamaah-putri.jpg',
                'photos' => [
                    'pengajian-jamaah-putri.jpg' => 'Pengajian jamaah putri, 6 Februari 2025',
                    'jadwal-thalabul-ilmi-2026.jpg' => 'Jadwal Thalabul Ilmi 2026',
                    'jadwal-kajian-2025.jpg' => 'Jadwal kajian 2025 di serambi masjid',
                ],
            ],
            [
                'slug' => 'tpq-dan-madrasah-diniyah',
                'title' => 'TPQ & Madrasah Diniyah Nurul Haqq',
                'category' => 'tpq-madrasah',
                'description' => "Papan visi dan misi Madrasah Diniyah serta Taman Pendidikan Al-Qur'an (TPQ) Nurul Haqq.",
                'date' => null,
                'location' => 'Masjid Nurul Haqq',
                'cover' => 'papan-visi-misi-tpq.jpg',
                'photos' => [
                    'papan-visi-misi-tpq.jpg' => "Visi dan misi Taman Pendidikan Al-Qur'an Nurul Haqq",
                    'papan-madrasah-diniyah.jpg' => 'Visi dan misi Madrasah Diniyah Nurul Haqq',
                ],
            ],
        ];

        foreach ($albums as $index => $data) {
            $album = GalleryAlbum::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => $data['title'],
                    'category_id' => $categoryIds[$data['category']] ?? null,
                    'description' => $data['description'],
                    'date' => $data['date'],
                    'location' => $data['location'],
                    'status' => PublicationStatus::Published,
                    'sort_order' => $index + 1,
                ],
            );

            $sortOrder = 1;

            foreach ($data['photos'] as $file => $caption) {
                $source = $sourceDir.'/'.$file;

                if (! is_file($source)) {
                    continue;
                }

                // importFile memakai data lama bila path yang sama sudah ada, jadi seeder aman dijalankan ulang.
                $media = $uploader->importFile($source, 'galeri/seed/'.$file, $caption ?? $data['title']);

                $album->photos()->updateOrCreate(
                    ['image_id' => $media->id],
                    ['caption' => $caption, 'sort_order' => $sortOrder++],
                );

                if ($file === $data['cover']) {
                    $album->update(['cover_image_id' => $media->id]);
                }
            }
        }

        $this->seedVideos($categoryIds);
        $this->seedArticles();
    }

    /**
     * Sinkronisasi data video YouTube dari database produksi (teks/tautan saja, tanpa storage lokal).
     *
     * @param  Collection<string, int>  $categoryIds
     */
    private function seedVideos($categoryIds): void
    {
        $videos = [
            [
                'youtube_url' => 'https://youtu.be/mPq_Tu0hPA0?si=S4aRgixNjTt2FBZa',
                'youtube_id' => 'mPq_Tu0hPA0',
                'title' => '🕰15-11-2026🕋Masjid NURUL HAQQ GTA TAWANGSARI TAMAN SDA📗IRSYADUL IBAD📆AHAD',
                'duration' => '56:48',
                'category' => 'kajian-pengajian',
                'date' => '2026-11-15',
                'published_at' => '2026-11-22 19:33:19',
            ],
            [
                'youtube_url' => 'https://youtu.be/psnge_NAszc?si=boOvUPdfeTKAEtoH',
                'youtube_id' => 'psnge_NAszc',
                'title' => '🕰8-11-2026🕋Masjid NURUL HAQQ Griyo Taman Asri Tawangsari Taman Sidoarjo📗Irsyadul Ibad📆Ahad Maghrib',
                'duration' => '52:23',
                'category' => 'kajian-pengajian',
                'date' => '2026-11-08',
                'published_at' => '2026-11-22 19:35:31',
            ],
            [
                'youtube_url' => 'https://youtu.be/rW1YSVMS1EQ?si=NqixSw5TVyo9OepF',
                'youtube_id' => 'rW1YSVMS1EQ',
                'title' => "🕰1-11-2026🕋Masjid NURUL HAQQ GTA Tawangsari Taman SDA📗Irsyadul Ibad_Sunnah Ab'adh📆Ahad Maghrib",
                'duration' => '42:31',
                'category' => 'kajian-pengajian',
                'date' => '2026-11-01',
                'published_at' => '2026-11-22 19:37:22',
            ],
            [
                'youtube_url' => 'https://youtu.be/V2V6Z9RpT-8?si=QaiVKoIBaFZjDx2O',
                'youtube_id' => 'V2V6Z9RpT-8',
                'title' => '🕰22-11-2026🕋Masjid SUBAKIR GELURAN Taman Sidoarjo📗Risalah Muawanah📆Ahad (2-4) Shubuh',
                'duration' => null,
                'category' => null,
                'date' => '2026-11-22',
                'published_at' => '2026-11-22 19:57:48',
            ],
            [
                'youtube_url' => 'https://youtu.be/dFzOiRgIxPM?si=Q7btdzCkTAgRjpuu',
                'youtube_id' => 'dFzOiRgIxPM',
                'title' => '🕰21-11-2026🕋Musholla BAITUSSALAM MEGARE Ngelom Taman Sidoarjo📗JAWAHIRUL BUKHARI📆Sabtu(1-3-5) Maghrib',
                'duration' => null,
                'category' => null,
                'date' => '2026-11-21',
                'published_at' => '2026-11-22 19:59:27',
            ],
            [
                'youtube_url' => 'https://youtu.be/grBjO6VUMwE?si=PrMIGGtv_jVqg4M0',
                'youtube_id' => 'grBjO6VUMwE',
                'title' => '🕰16-11-2026🕋Musholla DARUL KAROMAH TAMAN RT4 TAMAN SDA📗NASHOIHUL IBAD📆SENIN MAGHRIB',
                'duration' => null,
                'category' => null,
                'date' => '2026-11-16',
                'published_at' => '2026-11-22 20:00:09',
            ],
        ];

        $sortOrder = 1;

        foreach ($videos as $video) {
            GalleryVideo::query()->updateOrCreate(
                ['youtube_id' => $video['youtube_id']],
                [
                    'youtube_url' => $video['youtube_url'],
                    'title' => $video['title'],
                    'duration' => $video['duration'],
                    'category_id' => $video['category'] ? ($categoryIds[$video['category']] ?? null) : null,
                    'date' => $video['date'],
                    'status' => PublicationStatus::Published,
                    'published_at' => $video['published_at'],
                    'source' => GalleryVideo::SOURCE_MANUAL,
                    'sort_order' => $sortOrder++,
                ],
            );
        }
    }

    /**
     * Sinkronisasi artikel teks dari database produksi (tanpa cover_image_id yang berasal dari storage lama).
     */
    private function seedArticles(): void
    {
        Article::query()->updateOrCreate(
            ['slug' => 'masjid-nurul-haqq'],
            [
                'title' => 'Masjid Nurul Haqq',
                'author' => 'Tim Kreatif',
                'category' => null,
                'excerpt' => 'Sejarah dan profile Masjid Nurul Haqq',
                'body' => "Pusat ibadah, pendidikan, dan pemberdayaan umat\nMenjadi pusat ibadah, pendidikan, dan pemberdayaan umat menuju masyarakat yang berakhlak mulia dan sejahtera di tengah keharmonisan lingkungan Griya Taman Asri.\n\nSejarah\nMasjid Nurul Haqq berada di bawah naungan Yayasan Nurul Haqq dan melayani jamaah di lingkungan Griya Taman Asri, Tawangsari. Selain sholat berjamaah, masjid menjadi tempat pengajian, pendidikan Al-Qur'an anak, dan pengelolaan dana umat.\n\nMasjid Nurul Haqq dirintis pada 2008 melalui gotong royong warga Griya Taman Asri. Ruang ibadah dikembangkan pada 2012, disusul program TPQ pada 2015 dan layanan sosial jamaah pada 2020. Catatan ini merupakan contoh ringkas dan dapat dilengkapi dengan data resmi masjid.",
                'cover_image_id' => null,
                'status' => PublicationStatus::Published,
                'published_at' => '2026-11-23 00:00:00',
            ],
        );
    }

    private function removeDemoContent(): void
    {
        GalleryAlbum::query()
            ->whereIn('slug', self::DEMO_ALBUM_SLUGS)
            ->whereDoesntHave('photos')
            ->delete();

        Article::query()
            ->whereIn('slug', self::DEMO_ARTICLE_SLUGS)
            ->whereNull('cover_image_id')
            ->delete();

        GalleryCategorySeeder::removeUnusedDemoCategories();
    }
}
