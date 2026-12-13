SET @h = (SELECT password_hash FROM users WHERE username='s101');

INSERT INTO users (username, full_name, email, password_hash, role, cohort_id, roll_no, status) VALUES
('s116','Aditya Verma','s116@college.local',@h,'student',1,'BCA25013','active'),
('s117','Sneha Kapoor','s117@college.local',@h,'student',1,'BCA25014','active'),
('s118','Rahul Dutta','s118@college.local',@h,'student',1,'BCA25015','active'),
('s119','Meera Joshi','s119@college.local',@h,'student',1,'BCA25016','active'),
('s120','Karan Malhotra','s120@college.local',@h,'student',1,'BCA25017','active'),
('s121','Ishita Sen','s121@college.local',@h,'student',1,'BCA25018','active'),
('s122','Vikram Rao','s122@college.local',@h,'student',1,'BCA25019','active'),
('s123','Anjali Mishra','s123@college.local',@h,'student',2,'BBA25021','active'),
('s124','Debasish Pal','s124@college.local',@h,'student',2,'BBA25022','active'),
('s125','Tanvi Shah','s125@college.local',@h,'student',2,'BBA25023','active'),
('s126','Arnab Ghosh','s126@college.local',@h,'student',2,'BBA25024','active'),
('s127','Kavya Nair','s127@college.local',@h,'student',2,'BBA25025','active');