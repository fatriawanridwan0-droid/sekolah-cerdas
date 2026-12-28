-- Add teacher menu entries to group_menu table
-- First, get the teacher group ID: SELECT id FROM groups WHERE code = 'teacher';
-- Then run the INSERT below (replace X with the teacher group ID)

INSERT INTO group_menu (group_id, menu_id, can_view) VALUES 
  (3, (SELECT id FROM menus WHERE key_code = 'teacher.academic-year'), 1),
  (3, (SELECT id FROM menus WHERE key_code = 'teacher.class-promotion'), 1),
  (3, (SELECT id FROM menus WHERE key_code = 'teacher.lesson-schedule'), 1);