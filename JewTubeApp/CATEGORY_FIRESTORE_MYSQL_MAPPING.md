# Category Firestore → MySQL Mapping Reference

**Generated**: 2025-11-04
**Purpose**: Complete mapping of 27 Firestore categories to MySQL database IDs

---

## Complete Category List with Statistics

| MySQL ID | Category Name | Videos | Firebase ID | Status |
|----------|---------------|--------|-------------|--------|
| 1 | Torah Classes | 15,888 | oeY61c6gVvOryrK6GyzF | **CRITICAL** |
| 2 | Daily Dose | 1,312 | TaRCImsyZdErTfQGWREI | **CRITICAL** |
| 3 | Music | 1,143 | njfcr7fBpbO8MhfSYgJC | **CRITICAL** |
| 4 | Reflexiones | 255 | lMXuxUW60Jvsy97ectnm | **CRITICAL** |
| 5 | For Women | 187 | p5RT73pXr4HWmhTCiYLX | **CRITICAL** |
| 6 | Watch Your Eyes | 118 | 6J1T8DjEMSPc3CHQ4aFY | **CRITICAL** |
| 7 | Entretainament | 64 | DLqLfdI24nPHXaZkSfMd | **CRITICAL** |
| 8 | Tishá Be'av | 56 | sy1je8ggFL12jIuldHZb | **CRITICAL** |
| 9 | Rosh Hashana | 47 | AoEPfXvp5AsBS923No4i | **CRITICAL** |
| 10 | Pesach | 40 | 1QnxnDIx9x5xgCi0TO7z | **CRITICAL** |
| 11 | JewTube Originals | 33 | PLNzrI2mnhOH1l8M3wX9 | **CRITICAL** |
| 12 | Perashat Hashabua | 31 | sU3VjTi46XzgeweAjaM5 | **CRITICAL** |
| 13 | Asking The Rabbi | 22 | zKrsIkA14mvSYgPqlgA9 | Normal |
| 14 | Purim | 17 | w1cOKoxQPD1X1YUMhBlf | Normal |
| 15 | Chanukah | 12 | JKAUUmaITI2bI8dwz6Ok | Normal |
| 16 | Shavuot | 12 | sPXoCEHU3TlNwKp0BgWx | Normal |
| 17 | ERETZ ISRAEL 🇮🇱 | 12 | xydj6B4FHUdBtC7FteDg | Normal |
| 18 | Documentaries | 11 | 9zwd0t9gCrhtSY7VyxLJ | Normal |
| 19 | Yom Kippur | 11 | ClHIFjX43vKrFBRi188k | Normal |
| 20 | Sukkot | 11 | kG4j9mfAPIaNjSRvkUZv | Normal |
| 21 | Lag Baomer | 6 | trgigxqAM19zaawBRuvl | Normal |
| 22 | NATURE | 4 | IkDJYiinPEPMPHB12JLz | Normal |
| 23 | World of Kids | 4 | RKtoUP4kwFFjYUIhfi5g | Normal |
| 24 | Movies | 3 | eVOSxm8ZDJggZKrQRFZL | Normal |
| 25 | Other | 2 | YokmxRG0hPgAlmaGQFCs | Normal |
| 26 | Recipes | 0 | S4Nq6ajcIEZStZZkovXT | Empty |
| 27 | אהרלה וינטרוב | 0 | kSilskGEo2OoF4uFK6SW | Empty |

---

## Migration SQL Template

```sql
-- Clear existing test data (if needed)
DELETE FROM categories WHERE id > 0;

-- Insert all 27 categories
INSERT INTO categories (id, name, enabled, created_at, updated_at) VALUES
(1, 'Torah Classes', 1, NOW(), NOW()),
(2, 'Daily Dose', 1, NOW(), NOW()),
(3, 'Music', 1, NOW(), NOW()),
(4, 'Reflexiones', 1, NOW(), NOW()),
(5, 'For Women', 1, NOW(), NOW()),
(6, 'Watch Your Eyes', 1, NOW(), NOW()),
(7, 'Entretainament', 1, NOW(), NOW()),
(8, 'Tishá Be\'av', 1, NOW(), NOW()),
(9, 'Rosh Hashana', 1, NOW(), NOW()),
(10, 'Pesach', 1, NOW(), NOW()),
(11, 'JewTube Originals', 1, NOW(), NOW()),
(12, 'Perashat Hashabua', 1, NOW(), NOW()),
(13, 'Asking The Rabbi', 1, NOW(), NOW()),
(14, 'Purim', 1, NOW(), NOW()),
(15, 'Chanukah', 1, NOW(), NOW()),
(16, 'Shavuot', 1, NOW(), NOW()),
(17, 'ERETZ ISRAEL 🇮🇱', 1, NOW(), NOW()),
(18, 'Documentaries', 1, NOW(), NOW()),
(19, 'Yom Kippur', 1, NOW(), NOW()),
(20, 'Sukkot', 1, NOW(), NOW()),
(21, 'Lag Baomer', 1, NOW(), NOW()),
(22, 'NATURE', 1, NOW(), NOW()),
(23, 'World of Kids', 1, NOW(), NOW()),
(24, 'Movies', 1, NOW(), NOW()),
(25, 'Other', 1, NOW(), NOW()),
(26, 'Recipes', 1, NOW(), NOW()),
(27, 'אהרלה וינטרוב', 1, NOW(), NOW());
```

---

## Category Mapping by Video Count

### Tier 1: Major Categories (1000+ videos)
- **Torah Classes**: 15,888 videos (82% of all categorized content)
- **Daily Dose**: 1,312 videos
- **Music**: 1,143 videos

### Tier 2: Medium Categories (100-999 videos)
- **Reflexiones**: 255 videos
- **For Women**: 187 videos
- **Watch Your Eyes**: 118 videos
- **Entretainament**: 64 videos
- **Tishá Be'av**: 56 videos
- **Rosh Hashana**: 47 videos
- **Pesach**: 40 videos
- **JewTube Originals**: 33 videos
- **Perashat Hashabua**: 31 videos

### Tier 3: Small Categories (10-99 videos)
- **Asking The Rabbi**: 22 videos
- **Purim**: 17 videos
- **Chanukah**: 12 videos
- **Shavuot**: 12 videos
- **ERETZ ISRAEL 🇮🇱**: 12 videos
- **Documentaries**: 11 videos
- **Yom Kippur**: 11 videos
- **Sukkot**: 11 videos
- **Lag Baomer**: 6 videos
- **NATURE**: 4 videos
- **World of Kids**: 4 videos
- **Movies**: 3 videos
- **Other**: 2 videos

### Tier 4: Empty Categories (0 videos)
- **Recipes**: 0 videos
- **אהרלה וינטרוב**: 0 videos

---

## Critical Categories (Must Work First)

These 3 categories contain 18,343 videos (94% of all categorized content):

| Rank | Category | Videos | % of Total |
|------|----------|--------|-----------|
| 1 | Torah Classes | 15,888 | 82.4% |
| 2 | Daily Dose | 1,312 | 6.8% |
| 3 | Music | 1,143 | 5.9% |
| **TOTAL** | **3 Categories** | **18,343** | **94.9%** |

**Priority**: Ensure these work first. If these show 0 videos, something is wrong with the migration.

---

## Implementation Notes

### Database Constraints
- MySQL `categories.id`: BIGINT PRIMARY KEY AUTO_INCREMENT (starting from 1)
- Platform Videos Foreign Key: `platform_videos.category_id` → `categories.id`
- Nullable: Videos can have `category_id = NULL` for uncategorized content

### Character Encoding
- Category "ERETZ ISRAEL 🇮🇱" contains emoji - ensure UTF-8 support
- Category "אהרלה וינטרוב" is Hebrew text - ensure UTF-8 support
- Category "Entretainament" has misspelling but keep for Firestore consistency

### Data Integrity
- Total videos that need category_id: ~18,319 videos
- Videos that will remain NULL: ~7,753 (from Firestore with no category field)
- Current state: All 11,072 MySQL videos have NULL category_id

---

## Verification Queries

After migration, run these to verify:

```sql
-- Check categories table is populated
SELECT COUNT(*) as category_count FROM categories;
-- Expected: 27

-- Check category distribution matches Firestore
SELECT category_id, COUNT(*) as video_count FROM platform_videos 
WHERE category_id IS NOT NULL 
GROUP BY category_id 
ORDER BY video_count DESC;
-- Expected: Max value ~15,888 for Torah Classes

-- Check for videos still without categories
SELECT COUNT(*) as uncategorized FROM platform_videos 
WHERE category_id IS NULL;
-- Expected: Some videos may still be NULL if Firestore had no category

-- Verify total
SELECT 
  COUNT(*) as total_videos,
  SUM(CASE WHEN category_id IS NOT NULL THEN 1 ELSE 0 END) as with_category,
  SUM(CASE WHEN category_id IS NULL THEN 1 ELSE 0 END) as without_category
FROM platform_videos;
```

---

## Related Files

- **Analysis**: `/Users/ech/Documents/Programacion/Jewtube/CATEGORY_MIGRATION_ANALYSIS.md`
- **Quick Summary**: `/Users/ech/Documents/Programacion/Jewtube/CATEGORY_MIGRATION_QUICK_SUMMARY.txt`
- **Models**: `app/Models/Category.php`, `app/Models/PlatformVideo.php`
- **Commands**: `app/Console/Commands/MigrateVideosToMySQL.php`
- **Controllers**: `app/Http/Controllers/Platform/HomeController.php`

---

## Next Steps

1. Create category migration command using this mapping
2. Populate MySQL categories table (27 records)
3. Update platform_videos with correct category_id values
4. Test category filtering on homepage
5. Verify each category shows correct video counts

