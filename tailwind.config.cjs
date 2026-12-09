/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        "./app/views/**/*.php",
        "./app/**/*.php",
        "./public/**/*.js"
    ],
    corePlugins: {
        preflight: false
    },
    theme: {
        extend: {
            colors: {
                lab: {
                    50: "#f3f8f6",
                    100: "#e5efeb",
                    500: "#47796e",
                    600: "#315d54",
                    700: "#264a43",
                    900: "#172e2a"
                }
            },
            borderRadius: {
                apple: "14px"
            }
        }
    },
    plugins: []
};