# Camagru

**Summary**: The objective of this project is to create a web application.

**Version**: 4

---

## Chapter I – Forewords

The history of communication is as old as humanity itself, and over the centuries mankind has continuously improved it through major revolutions.
overla
In 1794, Claude Chappe attempted to solve the problem of long‑distance communication, which at that time was limited by the speed of horses. During the French Revolution, he created an ingenious air‑telegraph system. Chappe’s “towers” were equipped with a movable mast that could be seen with binoculars from the nearest neighboring tower, usually located 10 to 15 kilometers away.

That same year, the Paris–Lille line became operational and allowed messages to be transmitted between the two cities in about nine minutes per letter, across fifteen towers. Naturally, the transmission time depended on the length of the message.

By 1844, a total of 534 towers were spread across French territory, connecting more than 5,000 kilometers and linking the most important cities.

However, this system had two major drawbacks: it could not operate at night due to poor visibility, and it required a large number of operators, with two operators every 15 kilometers.

Fortunately, we now live in the 21st century.

---

## Chapter II – Introduction

You are now ready to build your first professional‑level web applications. The web is a vast and rich environment that allows data and content to be shared quickly with people all around the world.

Having learned the basics, it is time to move beyond simple to‑do lists and basic e‑business websites and take on more ambitious projects.

This project is also an opportunity to discover new concepts and appreciate the beauty of:

- Responsive design  
- DOM manipulation  
- SQL debugging  
- Cross‑Site Request Forgery (CSRF)  
- Cross‑Origin Resource Sharing (CORS)  
- And more

---

## Chapter III – Objectives

This web project challenges you to create a small web application that allows basic photo and video editing using a webcam and a set of predefined images.

These images must include an alpha channel; otherwise, the superposition effect will not work as expected.

For example, you might capture the exact moment of an intergalactic cat launch as proof of concept.

Users of the application must be able to choose an image from a list of superposable elements (such as a photo frame or other objects), take a picture using their webcam, and view the final result, which combines both images.

All captured images must be public and allow other users to like and comment on them.

---

## Chapter IV – General Instructions

- This project will be evaluated exclusively by human reviewers. You are free to organize and name your files as you wish, provided that you follow the rules below.
- Your web application must generate no errors, warnings, or log messages in any console, both server‑side and client‑side. However, due to the absence of HTTPS, errors related to `getUserMedia()` are tolerated.
- You may use any language for the server‑side application, but for every function you use, you must verify that an equivalent exists in the PHP standard library.
- On the client side, pages must be written using HTML, CSS, and JavaScript.
- Modern containerization is mandatory.
- Keep in mind that certain technical choices can make your profile more attractive on the job market.
- Any framework, micro‑framework, or library that you did not create yourself and that does not have an equivalent in the PHP standard library is strictly forbidden, except for CSS frameworks that do not rely on forbidden JavaScript.
- Your application must not contain any security vulnerabilities. At a minimum, you must handle the cases described in the mandatory section, though you are encouraged to go further and consider data privacy and security in depth.
- You may use any web server you prefer, such as Apache, Nginx, or the built‑in PHP web server.
- Your application must be compatible at least with Firefox version 41 or higher and Chrome version 46 or higher.

For security reasons, all credentials, API keys, environment variables, and similar sensitive information must be stored locally in a `.env` file and ignored by Git. Any credentials made public will result in immediate project failure.

---

## Chapter V – Mandatory Part

### V.1 Common Features

You must develop a web application. Although not strictly required, you are encouraged to structure it properly, for example using an MVC architecture.

Your website must have a proper layout, including at least a header, a main section, and a footer. It must display correctly on mobile devices and adapt to small screen resolutions.

All forms must include proper validation, and the entire site must be secured. This requirement is mandatory and will be carefully checked during evaluation. Examples of what is considered insecure include:

- Storing passwords in plain text or without encryption in the database.
- Allowing HTML or user‑provided JavaScript injection through poorly protected variables.
- Allowing the upload of unwanted or unsafe content to the server.
- Allowing SQL query manipulation.
- Using external forms to modify supposedly private data.

---

### V.2 User Features

- The application must allow users to register by providing at least a valid email address, a username, and a password with a minimum level of complexity.
- At the end of the registration process, users must confirm their account through a unique link sent to the provided email address.
- Users must then be able to log in using their username and password. They must also be able to request a password reset email if they forget their password.
- Users must be able to log out at any time, from any page, with a single click.
- Once logged in, users must be able to change their username, email address, or password.

---

### V.3 Gallery Features

- This section must be public and display all edited images created by users, ordered by creation date. Only logged‑in users may like or comment on images.
- When an image receives a new comment, the image author must be notified by email. This option must be enabled by default but can be disabled in the user’s preferences.
- The image list must be paginated, with at least five images displayed per page.

---

### V.4 Editing Features

This section must be accessible only to authenticated users. Any unauthenticated access attempt must be politely refused.

The editing page must contain two sections:

- A main section showing the webcam preview, a list of superposable images, and a button to capture a picture.
- A side section displaying thumbnails of all previously captured images.

The layout should follow the example shown in Figure V.1.

- Superposable images must be selectable, and the capture button must remain inactive until an image has been selected.
- The creation of the final image, including the superposition process, must be handled on the server side.
- Since not all users have a webcam, the application must allow users to upload an image instead of capturing one.
- Users must be able to delete their own edited images, but not those created by others.

---

### V.5 Constraints and Mandatory Requirements

In summary, the application must comply with the following technical constraints:

- **Authorized languages**:
  - Server: Any language, limited to the PHP standard library
  - Client: HTML, CSS, and JavaScript using only native browser APIs

- **Authorized frameworks**:
  - Server: Any framework limited to the PHP standard library
  - Client: CSS frameworks are allowed as long as they do not include forbidden JavaScript

Your project must include at least one container that allows the site to be deployed using a single command. Any solution equivalent to `docker-compose` is acceptable.

---

## Chapter VI – Bonus Part

If the mandatory part is completed fully and correctly, you may add any bonus features you wish. These will be evaluated by reviewers, provided that all bonus features respect the project requirements, particularly that image processing remains server‑side.

Possible bonus ideas include:

- Using AJAX for client‑server communication.
- Providing a live preview of the edited result directly on the webcam feed.
- Implementing infinite scrolling for the gallery.
- Allowing users to share their images on social networks.
- Rendering animated GIFs.

The bonus section will only be evaluated if the mandatory part is perfectly completed. If any mandatory requirement is missing or malfunctioning, the bonus part will not be considered.

---

## Chapter VII – Submission and Peer Evaluation

Submit your assignment through your Git repository as usual. Only the content inside the repository will be evaluated during the defense. Be sure to double‑check folder and file names to ensure they are correct.

