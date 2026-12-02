<script setup>
import { provide, ref } from 'vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Lightbox from '@/components/ui/Lightbox.vue';
import SitePage from '@/components/public/SitePage.vue';
import CheckList from '@/components/public/guide/CheckList.vue';
import Code from '@/components/public/guide/Code.vue';
import ConfigShots from '@/components/public/guide/ConfigShots.vue';
import ConfigTable from '@/components/public/guide/ConfigTable.vue';
import Ext from '@/components/public/guide/Ext.vue';
import GuideToc from '@/components/public/guide/GuideToc.vue';
import Hl from '@/components/public/guide/Hl.vue';
import Lead from '@/components/public/guide/Lead.vue';
import Shot from '@/components/public/guide/Shot.vue';
import Step from '@/components/public/guide/Step.vue';
import Steps from '@/components/public/guide/Steps.vue';
import Stop from '@/components/public/guide/Stop.vue';
import SubHeading from '@/components/public/guide/SubHeading.vue';
import TourNav from '@/components/public/guide/TourNav.vue';
import UrlRow from '@/components/public/guide/UrlRow.vue';
import { OPEN_SHOT, SHOT_URLS, SHOTS } from '@/components/public/guide/shots';

/**
 * Laravel `/app-setup-guide` (app-setup-guide.blade.php): the illustrated tour for connecting
 * Instagram + Facebook auto-publishing. Public; linked from the studio's social posting settings.
 * Anchors (#requirements, #stop1 … #stop9, #launch) match the Laravel page.
 */
const TOC = [
    { id: 'requirements', label: 'Requirements' },
    { id: 'stop1', label: 'Instagram Pro Account' },
    { id: 'stop2', label: 'Link FB & Instagram' },
    { id: 'stop3', label: 'Create Facebook Page' },
    { id: 'stop4', label: 'Find Your Page ID' },
    { id: 'stop5', label: 'Full Page Access' },
    { id: 'stop6', label: 'Create Meta App' },
    { id: 'stop7', label: 'Get Access Token' },
    { id: 'stop8', label: 'Test & Find IG ID' },
    { id: 'stop9', label: 'Collect Config Values' },
];
const EXPLORER = 'https://developers.facebook.com/tools/explorer';
const META = [
    ['', '10', 'stops'],
    ['', '38', 'illustrated steps'],
    ['Estimated', '45–60 min', ''],
    ['', '41', 'screenshots'],
];

// One lightbox for every screenshot, with arrows through all of them.
const shotIndex = ref(null);
provide(OPEN_SHOT, (n) => (shotIndex.value = n - 1));
</script>

<template>
    <SitePage path="app-setup-guide" title="Auto-Publish Your Artwork to Instagram & Facebook" fallback-description="A step-by-step setup tour: link your Instagram business account to a Facebook Page and create the Meta app that auto-publishes your artwork.">
        <template #intro>
            <p>
                A guided, step-by-step setup that links your Instagram business account to a Facebook Page and creates the Meta app your website needs. Every step shows the matching screenshot, numbered so
                you never lose your place.
            </p>
            <ul class="mx-auto mt-5 flex max-w-2xl flex-wrap justify-center gap-2">
                <li v-for="[pre, b, t] in META" :key="b" class="tabular rounded-full border border-white/25 bg-black/30 px-3 py-1 text-[13px] text-white/80 [&_b]:font-semibold [&_b]:text-white">
                    {{ pre }} <b>{{ b }}</b> {{ t }}
                </li>
            </ul>
        </template>

        <div id="top" class="tm-guide mx-auto max-w-6xl scroll-mt-24">
            <div class="lg:grid lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-8">
                <GuideToc :items="TOC" />

                <article class="min-w-0 space-y-6">
                    <Stop id="requirements" :n="0" kicker="Getting Ready" title="What You Need Before You Start">
                      <Lead>
                        Sign in to each item below <b>as the account owner</b>, since the permanent access token is tied to whoever authorizes it. In the stops that follow, every numbered step shows the
                        screenshot that matches it directly underneath — labelled with the same step number.
                      </Lead>
                      <CheckList
                        :items="['Instagram Business / Creator account', 'Facebook account & Facebook Page', 'Linked Facebook & Instagram account', 'Full Page access via Meta Business Suite', 'Meta Developer App']"
                      />
                      <UrlRow
                        label="Where you'll work today"
                        :links="[['instagram.com', 'https://www.instagram.com/'], ['facebook.com', 'https://www.facebook.com/'], ['business.facebook.com', 'https://business.facebook.com/'], ['developers.facebook.com', 'https://developers.facebook.com/']]"
                      />
                      <Alert tone="warning" title="Tip">
                        Complete the tour in order. Skipping steps causes <Hl>permission errors</Hl> and hides the linked Instagram account from the API.
                      </Alert>
                      <TourNav :next="['stop1', 'Step-by-step · Stop 1']" />
                    </Stop>

                    <Stop id="stop1" :n="1" kicker="Instagram Setup" title="Turn Your Instagram into a Professional Account">
                      <Lead>
                        A personal profile cannot be linked to Facebook for business use. Convert it to a <Hl>Business</Hl> or <Hl>Creator</Hl> account first.
                      </Lead>
                      <Steps>
                        <Step n="1">
                          Open the Instagram app (<Ext href="https://www.instagram.com/" text="instagram.com" />) and go to your <b>Profile</b>.
                        </Step>
                        <Step n="2">
                          Tap the <Hl>☰ menu</Hl> in the top-right corner.
                        </Step>
                        <Step n="3">
                          Tap <Hl>Settings and activity</Hl>.
                        </Step>
                        <Step n="4">
                          Scroll to <Hl>For professionals → Account type and tools</Hl>, then tap <Hl>Switch to professional account</Hl>.
                          <Shot :n="1" tag="Step 1.4 · Screenshot">
                            <b class="text-foreground">Matches Step 1.4:</b> this is the <b>“Account type and tools”</b> screen where you switch to a professional account.
                          </Shot>
                        </Step>
                        <Step n="5">
                          Choose a <Hl>category</Hl> that fits your business.
                        </Step>
                        <Step n="6">
                          Select <Hl>Business</Hl> or <Hl>Creator</Hl> as the account type.
                        </Step>
                        <Step n="7">
                          Follow the prompts to finish the setup.
                          <Shot :n="2" tag="Step 1.7 · Screenshot">
                            <b class="text-foreground">Matches Step 1.7:</b> pick a <b>category</b>, select <b>Business</b> or <b>Creator</b>, and complete the prompts.
                          </Shot>
                        </Step>
                        <Step n="8">
                          Your account is now a professional account — with <Hl>insights</Hl>, a <Hl>professional dashboard</Hl>, and <Hl>creator tools</Hl>.
                        </Step>
                      </Steps>
                      <TourNav :prev="['requirements', 'Requirements']" :next="['stop2', 'Stop 2 · Link FB & Instagram']" />
                    </Stop>

                    <Stop id="stop2" :n="2" kicker="Connect Accounts" title="Connect Facebook to Instagram">
                      <Lead>Linking both accounts lets them share permissions, so the Facebook Page — created in Stop 3 — can expose your Instagram business account to the API.</Lead>
                      <SubHeading>Via Accounts Center</SubHeading>
                      <Steps>
                        <Step n="1">
                          Open Instagram → go to your <b>Profile</b>.
                        </Step>
                        <Step n="2">
                          Tap the <Hl>☰ menu</Hl> in the top-right corner.
                        </Step>
                        <Step n="3">
                          Tap <Hl>Settings and activity</Hl>.
                        </Step>
                        <Step n="4">
                          Scroll down and select <Hl>Accounts Center</Hl>.
                        </Step>
                        <Step n="5">
                          Tap <Hl>Accounts → Add accounts</Hl>.
                        </Step>
                        <Step n="6">
                          Choose <Hl>Add Facebook account</Hl>.
                        </Step>
                        <Step n="7">
                          Log in to Facebook (<Ext href="https://www.facebook.com/" text="facebook.com" />) if prompted.
                        </Step>
                        <Step n="8">Confirm you want to connect the two accounts.</Step>
                        <Step n="9">
                          Return to Accounts Center and confirm <b>both accounts are listed</b>.
                        </Step>
                      </Steps>
                      <SubHeading>Connect a Creator account to a Facebook Page</SubHeading>
                      <Steps>
                        <Step n="1">
                          Go to your Instagram <b>Profile</b>.
                        </Step>
                        <Step n="2">
                          Tap <Hl>Edit profile</Hl>.
                        </Step>
                        <Step n="3">
                          Under <Hl>Public business information</Hl>, look for <b>Page</b>.
                        </Step>
                        <Step n="4">
                          Tap <Hl>Connect or create</Hl>.
                        </Step>
                        <Step n="5">Select the Facebook Page you want to connect.</Step>
                        <Step n="6">Confirm the connection.</Step>
                      </Steps>
                      <div class="rounded-xl border border-dashed bg-muted/40 p-3.5 text-sm text-muted-foreground">
                        <b class="text-foreground">About the screenshots:</b> the original deck has no screenshots for this stop — these screens are only reachable inside the app, so follow the steps
                        above to complete the linking.
                      </div>
                      <Alert tone="info" title="What this unlocks">
                        Cross-posting, shared messaging, and advertising tools — plus the <Code>instagram_business_account</Code> link used in Stop 8.
                      </Alert>
                      <TourNav :prev="['stop1', 'Stop 1']" :next="['stop3', 'Stop 3 · Create Facebook Page']" />
                    </Stop>

                    <Stop id="stop3" :n="3" kicker="Create the Page" title="Create a Facebook Page for Your Artwork">
                      <Lead>
                        The API attaches Instagram data to a <b>Facebook Page</b>. Follow each step — its screenshot is shown right beneath it.
                      </Lead>
                      <Steps>
                        <Step n="1">
                          Open Facebook (<Ext href="https://www.facebook.com/" text="facebook.com" />) and open your profile menu, then click <Hl>See more</Hl>.
                          <Shot :n="3" tag="Step 3.1 · Screenshot">
                            <b class="text-foreground">Step 3.1 —</b> open the profile menu and click <b>See more</b>.
                          </Shot>
                        </Step>
                        <Step n="2">
                          Click <Hl>Pages</Hl>.
                          <Shot :n="4" tag="Step 3.2 · Screenshot">
                            <b class="text-foreground">Step 3.2 —</b> click <b>Pages</b>.
                          </Shot>
                        </Step>
                        <Step n="3">
                          Click <Hl>Create new page</Hl>.
                          <Shot :n="5" tag="Step 3.3 · Screenshot">
                            <b class="text-foreground">Step 3.3 —</b> click <b>Create new page</b>.
                          </Shot>
                        </Step>
                        <Step n="4">
                          Select <Hl>Public Page</Hl> as the page type.
                          <Shot :n="6" tag="Step 3.4 · Screenshot">
                            <b class="text-foreground">Step 3.4 —</b> select <b>Public Page</b>.
                          </Shot>
                        </Step>
                        <Step n="5">
                          Fill in the page details — name, category, description, photo.
                          <Shot :n="7" tag="Step 3.5 · Screenshot">
                            <b class="text-foreground">Step 3.5 —</b> fill in the page details and click <b>Create Page</b>.
                          </Shot>
                        </Step>
                        <Step n="6">
                          Your new page is created.
                          <Shot :n="8" tag="Step 3.6 · Screenshot">
                            <b class="text-foreground">Step 3.6 —</b> the page is created and ready to configure.
                          </Shot>
                        </Step>
                        <Step n="7">
                          Complete the page setup / verification screen.
                          <Shot :n="9" tag="Step 3.7 · Screenshot">
                            <b class="text-foreground">Step 3.7 —</b> the page setup and verification screen.
                          </Shot>
                        </Step>
                        <Step n="8">
                          Sometimes the page details appear under the page’s <Hl>About</Hl> — this is normal.
                          <Shot :n="10" tag="Step 3.8 · Screenshot">
                            <b class="text-foreground">Step 3.8 —</b> page details sometimes appear under <b>About</b>.
                          </Shot>
                        </Step>
                      </Steps>
                      <TourNav :prev="['stop2', 'Stop 2']" :next="['stop4', 'Stop 4 · Find Your Page ID']" />
                    </Stop>

                    <Stop id="stop4" :n="4" kicker="Locate the Number" title="Find Your Facebook Page ID">
                      <Lead>
                        You’ll need the numeric <Hl>Page ID</Hl> for API calls. The quickest way is to read it straight from your Page’s URL — the <Code>asset_id</Code> value is the Page ID.
                      </Lead>
                      <Steps>
                        <Step n="1">
                          Open your Facebook Page and copy its URL from the browser address bar. Look for <Code>asset_id</Code> in the URL — the number after it is your <Hl>Page ID</Hl>.
                          <Shot :n="12" tag="Step 4.1 · Screenshot">
                            <b class="text-foreground">Step 4.1 —</b> the Page URL contains <Code>asset_id=938324292698372</Code>; that number is your Page ID.
                          </Shot>
                          <pre class="mt-3 whitespace-pre-wrap break-all rounded-xl border bg-muted/60 p-4 font-mono text-[13px] leading-relaxed text-foreground"><span class="text-muted-foreground"># Your Page URL · the asset_id value IS the Page ID</span>
https://www.facebook.com/YourPage/?ref=page_internal&amp;asset_id=<span class="font-semibold text-accent">938324292698372</span></pre>
                        </Step>
                        <Step n="2">
                          If you don’t see <Code>asset_id</Code> in the URL, open <Hl>Meta Business Suite</Hl> instead — your Pages are listed there.
                          <Shot :n="11" tag="Step 4.2 · Screenshot">
                            <b class="text-foreground">Step 4.2 —</b> click into <b>Meta Business Suite</b> to see your Page and its ID.
                          </Shot>
                        </Step>
                      </Steps>
                      <Alert tone="info" title="What is the Page ID?">
                        It’s the permanent numeric identifier of your Facebook Page. In the URL it appears as <Code>asset_id=…</Code> — that long number is the same value you’ll use everywhere as 
                        <Code>FACEBOOK PAGE ID</Code>. Example used throughout this guide: <Code>938324292698372</Code> — replace it with your own wherever it appears.
                      </Alert>
                      <TourNav :prev="['stop3', 'Stop 3']" :next="['stop5', 'Stop 5 · Full Page Access']" />
                    </Stop>

                    <Stop id="stop5" :n="5" kicker="Business Suite" title="Give Full Page Access in Meta Business Suite">
                      <Lead>
                        Use <Hl>Meta Business Suite</Hl> (<Ext href="https://business.facebook.com/" text="business.facebook.com" />). The person generating the token must hold <Hl>full control</Hl> of the
                        Page. Verify the role and fix it if needed.
                      </Lead>
                      <Steps>
                        <Step n="1">
                          In Meta Business Suite you’ll see your Pages and access level.
                          <Shot :n="13" tag="Step 5.1 · Screenshot">
                            <b class="text-foreground">Step 5.1 —</b> Business Suite lists your Pages and access level.
                          </Shot>
                        </Step>
                        <Step n="2">
                          Must check your account has <Hl>full access</Hl>.
                          <Shot :n="14" tag="Step 5.2 · Screenshot">
                            <b class="text-foreground">Step 5.2 —</b> verify the account shows <b>full access</b>.
                          </Shot>
                        </Step>
                        <Step n="3">
                          If access is not active, click <Hl>Edit</Hl>, fill in the details, and <Hl>Save</Hl>.
                          <Shot :n="15" tag="Step 5.3 · Screenshot">
                            <b class="text-foreground">Step 5.3 —</b> click <b>Edit</b>, fill in the details, and <b>Save</b>.
                          </Shot>
                        </Step>
                        <Step n="4">
                          Also open <Hl>Settings</Hl> in Business Suite.
                          <Shot :n="16" tag="Step 5.4 · Screenshot">
                            <b class="text-foreground">Step 5.4 —</b> click <b>Settings</b> in Business Suite.
                          </Shot>
                        </Step>
                        <Step n="5">
                          If the account has no full Page access, click <Hl>Manage</Hl>.
                          <Shot :n="17" tag="Step 5.5 · Screenshot">
                            <b class="text-foreground">Step 5.5 —</b> click <b>Manage</b> to adjust access.
                          </Shot>
                        </Step>
                        <Step n="6">
                          Add yourself to the Page with the required role.
                          <Shot :n="18" tag="Step 5.6 · Screenshot">
                            <b class="text-foreground">Step 5.6 —</b> add yourself to the Page with the right role.
                          </Shot>
                        </Step>
                      </Steps>
                      <Alert tone="warning" title="Why it matters">
                        A token generated without full Page access returns <Hl>permission errors</Hl> and cannot read the linked Instagram business account.
                      </Alert>
                      <TourNav :prev="['stop4', 'Stop 4']" :next="['stop6', 'Stop 6 · Create Meta App']" />
                    </Stop>

                    <Stop id="stop6" :n="6" kicker="Meta for Developers" title="Create a Meta Developer App">
                      <Lead>
                        Graph API calls must run inside an app. Create the app at the Facebook Developer portal (<Ext href="https://developers.facebook.com/" text="developers.facebook.com" />), then add the
                        Instagram and Facebook products.
                      </Lead>
                      <Steps>
                        <Step n="1">
                          Go to the <Hl>Graph API Explorer</Hl>: <Ext :href="EXPLORER" text="developers.facebook.com/tools/explorer" />.
                          <Shot :n="19" tag="Step 6.1 · Screenshot">
                            <b class="text-foreground">Step 6.1 —</b> the Graph API Explorer screen.
                          </Shot>
                        </Step>
                        <Step n="2">
                          Log in with your Facebook account.
                          <Shot :n="20" tag="Step 6.2 · Screenshot">
                            <b class="text-foreground">Step 6.2 —</b> log in to Meta for Developers.
                          </Shot>
                        </Step>
                        <Step n="3">
                          No app yet? Click <Hl>Create App</Hl>.
                          <Shot :n="21" tag="Step 6.3 · Screenshot">
                            <b class="text-foreground">Step 6.3 —</b> click <b>Create App</b> to start.
                          </Shot>
                        </Step>
                        <Step n="4">
                          Select the app type for your integration.
                          <Shot :n="22" tag="Step 6.4 · Screenshot">
                            <b class="text-foreground">Step 6.4 —</b> choose the app type.
                          </Shot>
                        </Step>
                        <Step n="5">
                          Fill in the app setup details.
                          <Shot :n="23" tag="Step 6.5 · Screenshot">
                            <b class="text-foreground">Step 6.5 —</b> fill in the app setup details.
                          </Shot>
                        </Step>
                        <Step n="6">
                          Your app is created and ready to configure.
                          <Shot :n="24" tag="Step 6.6 · Screenshot">
                            <b class="text-foreground">Step 6.6 —</b> the app is created and ready to configure.
                          </Shot>
                        </Step>
                        <Step n="7">
                          The app dashboard opens automatically.
                          <Shot :n="25" tag="Step 6.7 · Screenshot">
                            <b class="text-foreground">Step 6.7 —</b> the app dashboard opens automatically.
                          </Shot>
                        </Step>
                        <Step n="8">
                          Add the <Hl>Instagram</Hl> product to the app.
                          <Shot :n="26" tag="Step 6.8 · Screenshot">
                            <b class="text-foreground">Step 6.8 —</b> locate the Instagram product to add it.
                          </Shot>
                        </Step>
                        <Step n="9">
                          Click <Hl>Set up</Hl> under <Hl>Instagram</Hl>.
                          <Shot :n="27" tag="Step 6.9 · Screenshot">
                            <b class="text-foreground">Step 6.9 —</b> click <b>Set up</b> next to <b>Instagram</b>.
                          </Shot>
                        </Step>
                        <Step n="10">
                          Click <Hl>Set up</Hl> next to <Hl>Facebook Login</Hl>.
                          <Shot :n="28" tag="Step 6.10 · Screenshot">
                            <b class="text-foreground">Step 6.10 —</b> click <b>Set up</b> next to <b>Facebook Login</b>.
                          </Shot>
                        </Step>
                        <Step n="11">
                          Click <Hl>Save changes</Hl> — no fields need to be edited.
                          <Shot :n="29" tag="Step 6.11 · Screenshot">
                            <b class="text-foreground">Step 6.11 —</b> click <b>Save changes</b> without editing anything.
                          </Shot>
                        </Step>
                      </Steps>
                      <Alert tone="info">
                        <b class="text-foreground">No credit card or review needed</b> yet — a development app is enough to generate the tokens.
                      </Alert>
                      <TourNav :prev="['stop5', 'Stop 5']" :next="['stop7', 'Stop 7 · Get Access Token']" />
                    </Stop>

                    <Stop id="stop7" :n="7" kicker="Graph API Explorer" title="Generate Your Access Token">
                      <Lead>
                        Build a token with the right permissions in the <Hl>Graph API Explorer</Hl> — the token your website will use to publish automatically.
                      </Lead>
                      <Steps>
                        <Step n="1">
                          Search the web for <Hl>graph api explorer facebook</Hl> and open the highlighted developer link: <Ext :href="EXPLORER" text="developers.facebook.com/tools/explorer" />.
                          <Shot :n="30" tag="Step 7.1 · Screenshot">
                            <b class="text-foreground">Step 7.1 —</b> search and open the <b>Graph API Explorer</b> link.
                          </Shot>
                        </Step>
                        <Step n="2">
                          In the app dropdown, select your created app, then choose <Hl>Get App Token</Hl>.
                          <Shot :n="31" tag="Step 7.2 · Screenshot">
                            <b class="text-foreground">Step 7.2 —</b> select <b>Get App Token</b> from the token menu.
                          </Shot>
                        </Step>
                        <Step n="3">
                          Click <Hl>Generate Access Token</Hl> and set up the option if prompted.
                          <Shot :n="32" tag="Step 7.3 · Screenshot">
                            <b class="text-foreground">Step 7.3 —</b> click <b>Generate Access Token</b>.
                          </Shot>
                        </Step>
                        <Step n="4">
                          Switch back to <Hl>User Access Token</Hl>.
                          <Shot :n="33" tag="Step 7.4 · Screenshot">
                            <b class="text-foreground">Step 7.4 —</b> switch back to <b>User Access Token</b>.
                          </Shot>
                        </Step>
                        <Step n="5">
                          Add each permission below — one by one — from the list on the left.
                          <Shot :n="34" tag="Step 7.5 · Screenshot">
                            <b class="text-foreground">Step 7.5 —</b> add permissions one by one from the left list.
                          </Shot>
                        </Step>
                      </Steps>
                      <SubHeading>Permissions to select</SubHeading>
                      <CheckList mono
                        :items="['pages_show_list', 'business_management', 'instagram_basic', 'instagram_manage_comments', 'instagram_manage_insights', 'instagram_content_publish', 'instagram_manage_messages', 'pages_read_engagement', 'pages_manage_metadata', 'pages_read_user_content', 'pages_manage_posts', 'instagram_shopping_tag_products', 'instagram_branded_content_brand', 'instagram_branded_content_creator', 'instagram_branded_content_ads_brand', 'instagram_manage_events', 'instagram_manage_upcoming_events', 'instagram_manage_contents']"
                        muted="instagram_content_publish — duplicate in source, select once"
                      />
                      <Steps>
                        <Step n="6">
                          Once every permission above is added, click <Hl>Generate Access Token</Hl> again. This saves and applies all the permissions you selected — without this, the permissions aren’t
                          stored in the token.
                          <Alert tone="success" title="Save check" class="mt-3">
                            After re-generating, the token should now list e.g. <Code>pages_manage_posts</Code> and <Code>instagram_content_publish</Code> — that means the permissions were saved and will be
                            active for the API calls in Stop 8.
                          </Alert>
                        </Step>
                      </Steps>
                      <Alert tone="success" title="Note">
                        <Code>instagram_content_publish</Code> appears twice in the source material — selecting it once is enough.
                      </Alert>
                      <TourNav :prev="['stop6', 'Stop 6']" :next="['stop8', 'Stop 8 · Test & Find IG ID']" />
                    </Stop>

                    <Stop id="stop8" :n="8" kicker="Verify It Works" title="Test the Token & Find the Instagram Business ID">
                      <Lead>
                        Two quick API calls confirm the token and give you the last two values you need — run them in the <Hl>Graph API Explorer</Hl> (
                        <Ext :href="EXPLORER" text="developers.facebook.com/tools/explorer" />).
                      </Lead>
                      <SubHeading>1 · Check the token works</SubHeading>
                      <Steps>
                        <Step n="a">
                          In the Explorer, enter <Code>me/accounts</Code> and press <Hl>Submit</Hl> — you’ll see the <Hl>data response</Hl>.
                          <Shot :n="35" tag="Step 8a · Screenshot">
                            <b class="text-foreground">Step 8a —</b> <Code>me/accounts</Code> returns your Pages with their <b>Page IDs</b>. If <b>Submit</b> is disabled, click 
                            <b>Generate Access Token</b> again and repeat.
                          </Shot>
                        </Step>
                      </Steps>
                      <SubHeading>2 · Get the linked Instagram business account ID</SubHeading>
                      <Steps>
                        <Step n="a">
                          Build the query using the <Hl>Facebook Page ID</Hl> you already found: <Code>GET /{page_id}?fields=instagram_business_account</Code>.
                          <Shot :n="36" tag="Step 8b · Screenshot">
                            <b class="text-foreground">Step 8b —</b> for the example Page ID this becomes <Code>938324292698372?fields=instagram_business_account</Code>.
                          </Shot>
                        </Step>
                        <Step n="b">
                          You’ll get a response like this.
                          <Shot :n="37" tag="Step 8c · Screenshot">
                            <b class="text-foreground">Step 8c —</b> the response includes the <Code>instagram_business_account</Code> ID and username.
                          </Shot>
                        </Step>
                      </Steps>
                      <pre class="mt-3 whitespace-pre-wrap break-all rounded-xl border bg-muted/60 p-4 font-mono text-[13px] leading-relaxed text-foreground"><span class="text-muted-foreground"># Example request — swap in your own Page ID</span>
GET /<span class="font-semibold text-accent">938324292698372</span>?fields=<span class="text-success">instagram_business_account</span></pre>
                      <Alert tone="success" title="Success">
                        The response contains an <Code>instagram_business_account</Code> object with the <b>Instagram Business Account ID</b> and the <b>username</b>.
                      </Alert>
                      <TourNav :prev="['stop7', 'Stop 7']" :next="['stop9', 'Stop 9 · Collect Config Values']" />
                    </Stop>

                    <Stop id="stop9" :n="9" kicker="Final Stop" title="Verify Permissions & Collect the Config Values">
                      <SubHeading>Verify the permissions are applied</SubHeading>
                      <Steps>
                        <Step n="1">
                          Run <Code>me/permissions</Code> in the Explorer to verify the permissions you selected.
                          <Shot :n="38" tag="Step 9.1 · Screenshot">
                            <b class="text-foreground">Step 9.1 —</b> <Code>me/permissions</Code> lists each permission and its status.
                          </Shot>
                        </Step>
                        <Step n="2">
                          Confirm every permission shows <Hl>status: granted</Hl>.
                        </Step>
                      </Steps>
                      <SubHeading>Final values your website needs</SubHeading>
                      <Lead>
                        These values go into your TattooMe settings. The App ID &amp; Secret are found at <Ext href="https://developers.facebook.com/apps/" text="developers.facebook.com/apps" /> → your app → 
                        <Hl>App Settings → Basic</Hl>.
                      </Lead>
                      <ConfigTable />
                      <UrlRow
                        label="Direct links"
                        :links="[['My Meta Apps', 'https://developers.facebook.com/apps/'], ['Graph API Explorer', EXPLORER], ['Meta Business Suite', 'https://business.facebook.com/']]"
                      />
                      <ConfigShots />
                      <Alert tone="warning" title="Keep it secure">
                        The App Secret and Access Token grant <Hl>full control</Hl> of the business account. Store them in a secret manager and never commit them to a public repository.
                      </Alert>
                      <TourNav :prev="['stop8', 'Stop 8']" :done="['launch', 'Tour complete — Start Publishing']" />
                    </Stop>

                    <section id="launch" class="card scroll-mt-32 px-5 py-10 text-center sm:px-10 sm:py-12 lg:scroll-mt-24">
                        <Badge tone="success">You're all set</Badge>
                        <h2 class="mx-auto mt-4 max-w-xl text-2xl font-semibold tracking-tight sm:text-3xl">Your studio can now auto-publish artwork</h2>
                        <p class="mx-auto mt-3 max-w-xl text-[15px] text-muted-foreground">
                            Paste these values into your TattooMe software settings. From now on, artwork you publish on the site appears automatically on your Instagram and Facebook Page.
                        </p>
                        <div class="mt-6 flex flex-wrap justify-center gap-2">
                            <Button href="#top" variant="outline" size="lg">Restart the tour</Button>
                            <Button href="https://www.instagram.com/tattoome_app/" target="_blank" rel="noopener noreferrer" size="lg">Follow @tattoome_app</Button>
                        </div>
                    </section>
                </article>
            </div>
        </div>

        <Lightbox v-model:index="shotIndex" :images="SHOT_URLS" :alt="shotIndex !== null ? SHOTS[shotIndex][2] : 'Screenshot'" />
    </SitePage>
</template>
