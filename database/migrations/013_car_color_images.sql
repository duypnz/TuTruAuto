USE tu_tru_auto;

-- Add matching black exterior images for selected sample vehicles.
UPDATE cars
SET details_json = JSON_SET(
    COALESCE(NULLIF(details_json, ''), '{}'),
    '$.colors',
    JSON_SET(
        COALESCE(
            JSON_EXTRACT(details_json, '$.colors'),
            JSON_OBJECT('exterior', JSON_ARRAY('Trắng', 'Đen', 'Bạc', 'Xanh'), 'interior', JSON_ARRAY('Đen', 'Be'))
        ),
        '$.image_map',
        JSON_OBJECT('Đen', 'https://dealerimages.dealereprocess.com/image/upload/c_limit%2Cf_auto%2Cfl_lossy%2Cw_600/v1/svp/dep/25mercedesbenzglc300suv/mercedesbenz_25glc300suvglc_angularfront_black')
    )
)
WHERE slug = 'mercedes-benz-glc-300';

UPDATE cars
SET details_json = JSON_SET(
    COALESCE(NULLIF(details_json, ''), '{}'),
    '$.colors',
    JSON_SET(
        COALESCE(
            JSON_EXTRACT(details_json, '$.colors'),
            JSON_OBJECT('exterior', JSON_ARRAY('Trắng', 'Đen', 'Bạc', 'Đỏ'), 'interior', JSON_ARRAY('Đen', 'Be'))
        ),
        '$.image_map',
        JSON_OBJECT('Đen', 'https://www.lexus.com/content/dam/lexus/images/models/rx/2024/visualizer/350/exterior/19-inch-five-spoke-alloy-wheels/caviar/large-1.jpg')
    )
)
WHERE slug = 'lexus-rx-350-premium';

UPDATE cars
SET details_json = JSON_SET(
    COALESCE(NULLIF(details_json, ''), '{}'),
    '$.colors',
    JSON_SET(
        COALESCE(
            JSON_EXTRACT(details_json, '$.colors'),
            JSON_OBJECT('exterior', JSON_ARRAY('Trắng', 'Đen', 'Bạc', 'Đỏ'), 'interior', JSON_ARRAY('Đen', 'Be'))
        ),
        '$.image_map',
        JSON_OBJECT('Đen', 'https://tacarrent.com/cdn/shop/files/1734853543734.jpg?v=1734853730')
    )
)
WHERE slug = 'toyota-camry-hev-premium';

UPDATE cars
SET details_json = JSON_SET(
    COALESCE(NULLIF(details_json, ''), '{}'),
    '$.colors',
    JSON_SET(
        COALESCE(
            JSON_EXTRACT(details_json, '$.colors'),
            JSON_OBJECT('exterior', JSON_ARRAY('Trắng', 'Đen', 'Bạc', 'Đỏ'), 'interior', JSON_ARRAY('Đen', 'Be'))
        ),
        '$.image_map',
        JSON_OBJECT('Đen', 'https://static-cms-prod.vinfastauto.us/statics/field/image/press-kit/2023/01-12/VF9__13406.jpg')
    )
)
WHERE slug = 'vinfast-vf-9-plus';

UPDATE cars
SET details_json = JSON_SET(
    COALESCE(NULLIF(details_json, ''), '{}'),
    '$.colors',
    JSON_SET(
        COALESCE(
            JSON_EXTRACT(details_json, '$.colors'),
            JSON_OBJECT('exterior', JSON_ARRAY('Trắng', 'Đen', 'Bạc', 'Xanh'), 'interior', JSON_ARRAY('Đen', 'Be'))
        ),
        '$.image_map',
        JSON_OBJECT('Đen', 'https://fordthanhxuan.com.vn/Content/Uploads/files/419244848_122115643598240019_915201866220304091_n.jpg')
    )
)
WHERE slug = 'ford-everest-titanium';

UPDATE cars
SET details_json = JSON_SET(
    COALESCE(NULLIF(details_json, ''), '{}'),
    '$.colors',
    JSON_SET(
        COALESCE(
            JSON_EXTRACT(details_json, '$.colors'),
            JSON_OBJECT('exterior', JSON_ARRAY('Trắng', 'Đen', 'Bạc', 'Xanh'), 'interior', JSON_ARRAY('Đen', 'Be'))
        ),
        '$.image_map',
        JSON_OBJECT('Đen', 'https://hyundaihanoi.com/upload/product/anh-thuc-te-huyndai-tucson-2025-ban-tieu-chuan-mau-den4-032517140225.jpg')
    )
)
WHERE slug = 'hyundai-tucson-2.0';
