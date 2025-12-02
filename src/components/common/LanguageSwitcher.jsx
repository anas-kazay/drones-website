import React, { useEffect, useState } from "react";
import i18n from '../../../data/i18n';

export default function LanguageSwitcher() {
	const [lang, setLang] = useState(i18n.locale);

	useEffect(() => {
		// ensure document dir/lang reflect current setting
		i18n.locale = lang;
	}, [lang]);

	function toggle() {
		setLang((l) => (l === "fr" ? "ar" : "fr"));
	}

	return (
		<button
			onClick={toggle}
			className="w-10 h-10 overflow-hidden rounded focus:outline-none"
			aria-label="Switch language"
			title={lang === "fr" ? "العربية" : "Français"}
		>
			{/* Inline SVG flags fill the whole button so the surrounding button shell is not visible */}
			{lang === "fr" ? (
				/* show Morocco flag when current language is French (click to switch to Arabic) */
				<svg className="w-full h-full block" viewBox="0 0 64 48" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Morocco flag">
					<rect width="64" height="48" fill="#C1272D" />
					{/* Centered 5-point star centered at (32,24) so it is vertically centered */}
					<polygon fill="#006233" points="32,12 34.94,19.96 43.41,20.29 36.76,25.55 39.05,33.71 32,29 24.95,33.71 27.24,25.55 20.59,20.29 29.06,19.96" />
				</svg>
			) : (
				/* show France flag when current language is Arabic (click to switch to French) */
				<svg className="w-full h-full block" viewBox="0 0 3 2" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="France flag">
					<rect width="1" height="2" x="0" fill="#0055A4" />
					<rect width="1" height="2" x="1" fill="#FFFFFF" />
					<rect width="1" height="2" x="2" fill="#EF4135" />
				</svg>
			)}
		</button>
	);
}
