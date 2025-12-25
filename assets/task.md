Develop a WordPress plugin named DoContact to collect and store visitor contact submissions.

Form Requirements (* Required fields)
	•	1st Name* - Text field
	•	2nd Name - Text field
	•	Email* - Text field
	•	Phone Number* - Text field
	•	Service Required - Dropdown
	•	Message - Textarea

•	Email and phone number must be validated on both the frontend and backend.
•	The form should submit via AJAX, display a smooth loading animation during submission, and show a clean success/failure message afterward.

Data Handling
	•	All submitted data must be stored in a custom WordPress database table.
	•	The WordPress admin panel should include a dashboard page where all submissions can be viewed.

Coding Standards
	•	The plugin must be built using full OOP (Object-Oriented Programming).
	•	Must use WordPress native SQL/DB functions ($wpdb, prepare statements, table creation with dbDelta, etc.).