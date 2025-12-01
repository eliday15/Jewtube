<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Episode;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class CoursesSeeder extends Seeder
{
    /**
     * Seed the courses, episodes and settings tables.
     */
    public function run(): void
    {
        // Get existing S3 files
        $thumbnails = Storage::disk('s3')->files('courses/thumbnails');
        $insideThumbnails = Storage::disk('s3')->files('courses/inside_thumbnails');
        $trailers = Storage::disk('s3')->files('courses/trailers');

        $this->command->info("Found " . count($thumbnails) . " thumbnails");
        $this->command->info("Found " . count($insideThumbnails) . " inside thumbnails");
        $this->command->info("Found " . count($trailers) . " trailers");

        // Get enabled categories
        $categories = CourseCategory::where('enabled', true)->get();

        if ($categories->isEmpty()) {
            $this->command->error("No categories found! Please run the categories migration first.");
            return;
        }

        // Course titles for sample data
        $courseTitles = [
            'Introduction to Torah Study',
            'Hebrew Reading Fundamentals',
            'Jewish Prayer Basics',
            'Understanding the Parsha',
            'Shabbat Laws & Customs',
            'Jewish History Overview',
            'Talmud for Beginners',
            'Mussar & Personal Growth',
            'Jewish Ethics in Practice',
            'Holidays Throughout the Year',
            'Kashrut Fundamentals',
            'Family Purity Laws',
            'Jewish Philosophy',
            'Kabbalah Introduction',
            'Jewish Music & Culture',
        ];

        $courseDescriptions = [
            'A comprehensive introduction to Torah study methods and approaches.',
            'Learn to read Hebrew from the very beginning.',
            'Master the fundamentals of Jewish prayer.',
            'Weekly Torah portion analysis and insights.',
            'Practical guide to observing Shabbat.',
            'Journey through Jewish history from ancient times to today.',
            'Begin your journey into the sea of Talmud.',
            'Develop better character traits through Jewish wisdom.',
            'Apply Jewish ethical principles in daily life.',
            'Explore the meaning behind Jewish holidays.',
            'Learn about kosher food laws.',
            'Understanding the laws of family purity.',
            'Deep dive into Jewish philosophical thought.',
            'Introduction to mystical Jewish teachings.',
            'Explore the rich tradition of Jewish music.',
        ];

        // Create courses using existing S3 files
        $courseCount = min(count($thumbnails), count($trailers), 15);

        for ($i = 0; $i < $courseCount; $i++) {
            $category = $categories->random();

            $course = Course::create([
                'title' => $courseTitles[$i] ?? "Course " . ($i + 1),
                'description' => $courseDescriptions[$i] ?? "This is a sample course description.",
                'price' => rand(1, 5) * 10 + 9.99, // Random price: 19.99, 29.99, etc.
                'thumbnail_path' => $thumbnails[$i],
                'inside_thumbnail_path' => $insideThumbnails[$i] ?? $thumbnails[$i],
                'trailer_path' => $trailers[$i],
                'published' => true,
                'active' => true,
                'category_id' => $category->id,
            ]);

            $this->command->info("Created course: {$course->title}");

            // Create 3-5 episodes per course
            $episodeCount = rand(3, 5);
            $episodeVideos = Storage::disk('s3')->files('courses/episodes');

            for ($j = 0; $j < $episodeCount; $j++) {
                $videoPath = !empty($episodeVideos) && isset($episodeVideos[$j])
                    ? $episodeVideos[$j]
                    : $trailers[$i];

                Episode::create([
                    'course_id' => $course->id,
                    'title' => "Episode " . ($j + 1) . ": " . $this->getEpisodeTitle($j),
                    'description' => "Episode " . ($j + 1) . " of {$course->title}",
                    'video_path' => $videoPath,
                    'thumbnail_path' => $thumbnails[($i + $j) % count($thumbnails)],
                    'duration' => rand(10, 60) . ':' . str_pad(rand(0, 59), 2, '0', STR_PAD_LEFT), // Format: MM:SS
                ]);
            }
        }

        // Create banner setting
        $bannerFiles = Storage::disk('s3')->files('courses/banners');
        $bannerUrl = '';

        if (!empty($bannerFiles)) {
            // Generate a presigned URL for the banner
            $s3Service = new \App\Services\Api\S3Service();
            $bannerUrl = $s3Service->generateTemporaryUrl($bannerFiles[0], '24 hours');
        }

        Setting::updateOrCreate(
            ['key' => 'main_banner'],
            ['value' => $bannerUrl ?: 'https://via.placeholder.com/1920x1080?text=JewTube+Courses']
        );

        $this->command->info("Created banner setting");
        $this->command->info("Seeding complete!");
    }

    private function getEpisodeTitle(int $index): string
    {
        $titles = [
            'Getting Started',
            'Core Concepts',
            'Deep Dive',
            'Practical Applications',
            'Advanced Topics',
            'Summary & Review',
        ];

        return $titles[$index] ?? "Lesson " . ($index + 1);
    }
}
