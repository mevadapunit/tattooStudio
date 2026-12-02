<script>
    // Detect user's timezone (e.g., "Asia/Kolkata", "America/Los_Angeles")
    //const userTimezone = 'America/New_York'; // Test EDT
    //const userTimezone = 'Asia/Kolkata'; // Test IST
    //const userTimezone = 'America/Los_Angeles';
    const userTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone; //Dynamically fetch countrywise 
    console.log("Setting cookie:", userTimezone); // Debug line
    // Clear ALL cookies first (nuclear option)
    document.cookie.split(";").forEach(cookie => {
        const [name] = cookie.split("=");
        //document.cookie = `${name.trim()}=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT; SameSite=None`;
        document.cookie = `${name.trim()}=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT;`;
    });
    // Store timezone in a cookie (expires in 1 year)
    document.cookie = `user_timezone=${userTimezone}; path=/; max-age=${60 * 60 * 24 * 365}; SameSite=Lax`;
    console.log("Cookie set to:", userTimezone, "| All cookies:", document.cookie);
</script> 