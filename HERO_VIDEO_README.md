# Hero Video Management System

## Overview
The Hero Video Management System allows administrators to manage the main video displayed in the hero section of the homepage. This system replaces the hardcoded `video.MP4` file with a dynamic database-driven solution.

## Features

### ✅ **Add Hero Videos**
- Upload video files (MP4, AVI, MOV, WMV, FLV, WebM)
- Multi-language support (Kurdish, Arabic, English)
- Custom titles and subtitles

### ✅ **Edit Hero Videos**
- Modify video titles and subtitles
- Update video files
- Simple and streamlined interface

### ✅ **Delete Hero Videos**
- Remove videos from the system
- Automatic file cleanup (except default video.MP4)

### ✅ **Simplified Management**
- Single video upload focus
- No complex status management
- Easy-to-use interface

## Database Structure

The system creates a `hero_videos` table with the following fields:

```sql
- id: Auto-increment primary key
- title_ku/ar/en: Video titles in different languages
- subtitle_ku/ar/en: Video subtitles in different languages
- video_file: Uploaded video file name
- created_at/updated_at: Timestamps
```

## How to Use

### 1. **Access Admin Panel**
- Navigate to: `http://localhost/TashwanGroup/admin/`
- Login with admin credentials
- Click on "بەڕێوەبردنی ڤیدیۆی سەرەکی" (Hero Video Management)

### 2. **Add New Hero Video**
- Fill in the form with video details
- Upload a video file (optional)
- Set status to 'active'
- Click "زیادکردن" (Add)

### 3. **Edit Existing Video**
- Click the edit button (pencil icon) on any video
- Modify the desired fields
- Click "نوێکردنەوە" (Update)

### 4. **Delete Video**
- Click the delete button (trash icon)
- Confirm deletion
- Video files are automatically removed

## File Locations

- **Admin Panel**: `admin/hero_video_crud.php`
- **Database Table**: `hero_videos`
- **Upload Directory**: `uploads/`
- **Homepage Integration**: `index.php`

## Default Configuration

The system automatically creates a default hero video with:
- Title: "Tashwan Group"
- Subtitle: "پێشکەوتووترین چارەسەری پیشەیی"
- Video File: "video.MP4"
- Status: Active

## Security Features

- Admin authentication required
- File type validation for uploads
- SQL injection protection
- XSS prevention with htmlspecialchars
- Secure file handling

## Browser Support

- Modern browsers with HTML5 video support
- Fallback background for unsupported browsers
- Responsive design for mobile devices

## Troubleshooting

### Video Not Playing
1. Check if video file exists in uploads directory
2. Verify video format is supported
3. Ensure video file is properly uploaded

### Admin Panel Access Issues
1. Verify admin login credentials
2. Check session configuration
3. Ensure proper file permissions

### Upload Failures
1. Check upload directory permissions
2. Verify file size limits
3. Ensure supported file formats

## Future Enhancements

- Video compression and optimization
- Thumbnail generation
- Video analytics
- Multiple hero video support
- A/B testing capabilities

## Support

For technical support or questions about the Hero Video Management System, please contact the development team.
