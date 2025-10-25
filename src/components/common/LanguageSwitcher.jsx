import React, { useEffect, useState } from "react";
import i18n from "../../i18n";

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
			className="ml-4 px-3 py-1 border rounded bg-gray-100 hover:bg-gray-200"
			aria-label="Switch language"
			title={lang === "fr" ? "العربية" : "Français"}
		>
			{lang === "fr" ? "AR" : "FR"}
		</button>
	);
}
