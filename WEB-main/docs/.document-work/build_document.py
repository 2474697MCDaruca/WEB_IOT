from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
from copy import deepcopy
from hashlib import sha256
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.style import WD_STYLE_TYPE
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.text import WD_TAB_ALIGNMENT, WD_TAB_LEADER
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.text.paragraph import Paragraph
from PIL import Image
import json

ROOT=Path(__file__).resolve().parent.parent
WORK=ROOT/'.document-work'
REF=Path(r'C:/Users/CASSANDRA DARUCA/Downloads/Web_Systems_and_Technologies_Project_Documentation_Template5.docx')
OUT=ROOT/'Resort360_Project_Documentation_Editable.docx'
d=Document(REF)
original=list(d.paragraphs)
head=deepcopy(original[39]._p)
body=deepcopy(original[40]._p)
z=ZipFile(REF)
contract=f'''# Resort360 template contract
Reference: {REF}
SHA256: {sha256(REF.read_bytes()).hexdigest()}
Reference rendered with Microsoft Word to template.pdf and Poppler PNGs in template-render. Three pages inspected. Packaged renderer lacks LibreOffice on this Windows runtime; Word is the rendering fallback.
Three sections. All page sizes 12240 by 18720 twips, portrait 8.5 by 13 inches. Margins top 2780, right 360, bottom 640, left 1800 twips. Header 490 and footer 419 twips. Preserve section geometry and first-page behavior.
Times New Roman. Cover title and organization centered 18 point; member list 18 point. Main body Body Text 14 point. Main headings use original List Paragraph roman numbering, bold 14 point, tab at 780 twips. Body text left inset 780 twips. Preserve university letterhead including logos, text boxes, color, rules and all header/footer relationships.
Editable slots in word/document.xml: body paragraph 6 title, 7 organization, 16 member names retained as placeholders; paragraph 32 contents title and following contents entries. Paragraphs 39 to 56 headings and instructional placeholders replaced with project content. Clone heading and body patterns for expanded narrative. Blank spacer paragraphs may be collapsed for contents flow. Preserve section break paragraphs 17 and 33. Screenshots inserted inline with captions; existing image parts preserved. No source tables, controls or TOC fields are present in main body. Contents uses explicit page entries verified in Word; main headings retain source Roman numbering.
Ordered sections: introduction, purpose, audience, scope and limitations, hardware and software, technology stack, screenshots, user manual, conclusion, recommendations, curriculum vitae. Two-paragraph introduction and five purpose bullets. Separate scope and limitations lists. Curriculum vitae contains editable personal-detail fields, never invented biography.
Package inventory: template-parts.json. All original parts preserve-only except document.xml, document relationships, styles.xml, settings.xml and content types. New image relationships allowed; existing relationship targets unchanged. Original headers, footers, media, numbering, themes and custom XML remain byte-identical.
Content may expand by cloned paragraph patterns and deliberate page breaks. Page counts expected to increase; page sizes and letterhead must remain unchanged. Title style added with source 18 point formatting. Main headings given outline levels without changing numbering. New subheadings use the source body typeface and size in bold. Screenshot source images remain unchanged; dashboard uses Word image cropping for a legible viewport.
'''
(WORK/'artifact.md').write_text(contract,encoding='utf-8')

def replace(p,text,size=None,bold=None):
    props=deepcopy(p.runs[0]._r.rPr) if p.runs and p.runs[0]._r.rPr is not None else None
    p.clear(); r=p.add_run(text)
    if props is not None:r._r.insert(0,props)
    if size:r.font.size=Pt(size)
    if bold is not None:r.bold=bold
    r.font.color.rgb=RGBColor(0,0,0)
    return p

title=d.styles.add_style('Title',WD_STYLE_TYPE.PARAGRAPH)
title.base_style=d.styles['Normal']; title.font.name='Times New Roman';title.font.size=Pt(18);title.font.color.rgb=RGBColor(0,0,0)
replace(original[6],'Resort360',18);original[6].style=title
replace(original[7],'MNB Beach Resort',18)
# Preserve cover member placeholders; add a descriptive subtitle in a blank slot.
replace(original[9],'Web Systems and Technologies\nProject Documentation',14)
original[9].alignment=WD_ALIGN_PARAGRAPH.CENTER
replace(original[32],'TABLE OF CONTENTS',18)
# Remove empty spacer run-up to the contents while preserving both section breaks.
for p in original[18:32]:p._p.getparent().remove(p._p)
sp=original[32].insert_paragraph_before('')
sp.paragraph_format.line_spacing=Pt(36)
sp.paragraph_format.space_after=Pt(0)
sp.paragraph_format.keep_with_next=True
toc_anchor=original[33]
for p in original[34:]:p._p.getparent().remove(p._p)

def add(text='',kind='body',newpage=False):
    if newpage:
        sp=d.add_paragraph('')
        sp.paragraph_format.page_break_before=True
        sp.paragraph_format.line_spacing=Pt(36)
        sp.paragraph_format.space_before=Pt(0)
        sp.paragraph_format.space_after=Pt(0)
        sp.paragraph_format.keep_with_next=True
    el=deepcopy(head if kind=='heading' else body)
    for child in list(el):
        if child.tag!=qn('w:pPr'):el.remove(child)
    d._element.body.insert(len(d._element.body)-1,el)
    p=Paragraph(el,d._body)
    f=p.paragraph_format; f.keep_together=False;f.widow_control=True
    f.space_after=Pt(8);f.space_before=Pt(0);f.line_spacing=1.08
    r=p.add_run(text);r.font.name='Times New Roman';r.font.size=Pt(14);r.font.color.rgb=RGBColor(0,0,0)
    if kind in ('heading','sub'):
        r.bold=True;f.keep_with_next=True;f.space_before=Pt(12 if not newpage else 0)
    if kind=='heading':
        ol=OxmlElement('w:outlineLvl');ol.set(qn('w:val'),'0');el.get_or_add_pPr().append(ol)
    if kind=='bullet':
        r.text='• '+text
        f.left_indent=Inches(.72);f.first_line_indent=Inches(-.18)
    if kind=='small':r.font.size=Pt(11)
    return p

toc=[]
def H(text,newpage=False):
    p=add(text,'heading',newpage);toc.append(text);return p
def P(text):return add(text)
def S(text,newpage=False):return add(text,'sub',newpage)
def B(text):return add(text,'bullet')
def steps(items):
    for i,t in enumerate(items,1):add(f'{i}. {t}')

sp=d.add_paragraph('')
sp.paragraph_format.line_spacing=Pt(36)
sp.paragraph_format.space_after=Pt(0)
sp.paragraph_format.keep_with_next=True
H('INTRODUCTION')
P('MNB Beach Resort is the client organization for Resort360, a web application for coordinating accommodation reservations and resort operations. The system organizes rooms and cottages, guest records, payments, maintenance concerns and temperature readings in one workspace. Its users are the resort administrator, reception personnel, resort staff and registered guests.')
P('Resort360 supports the guest journey from account registration and room selection to reservation review, payment verification, arrival and departure. This document explains the project purpose, intended users, implemented scope, technical requirements and operating procedures. It also describes the conditions needed for email communication, electronic payment verification and ESP32 temperature monitoring.')
H('PURPOSE OF THE PROJECT')
for t in [
'Centralize reservations, guest information and accommodation availability so authorized personnel can retrieve consistent records.',
'Allow guests to check dates, compare rooms or cottages and submit reservations through their own accounts.',
'Track payment slips, verified receipts, outstanding balances and cancellation settlements while preserving transaction history.',
'Support daily operations through maintenance tracking, guest requests, notifications and temperature monitoring.',
'Provide role-based dashboards, searchable records and management reports for reviewing resort activity.'
]:B(t)

H('INTENDED AUDIENCE',True)
S('Administrator or resort owner')
P('The administrator manages accounts and permissions, accommodation details, reservations, payments, maintenance and monitoring devices. Management also uses reports, audit records and daily operation summaries. Administrator-only actions include payment voiding, device key management and reschedule quotations.')
S('Receptionist')
P('Reception personnel manage guest records and reservations, confirm or reject requests, record verified payments and coordinate check-in and check-out. They respond to guest service and support requests and review cancellation settlements within their authorized workflow.')
S('Resort staff')
P('Staff members use facility information, maintenance tasks and temperature monitoring to support resort upkeep. Their role does not grant access to guest administration, financial reports or account management.')
S('Registered guest')
P('Guests use their own accounts to check available accommodations, submit and monitor reservations, view payment slips and receipts, request a reschedule, cancel eligible bookings and send service or support requests. They can update their profile, review announcements and submit feedback after a completed stay.')
S('Project evaluators and future maintainers')
P('Faculty evaluators can use this documentation to understand the system and its boundaries. Future developers and technical personnel can use the technology descriptions and setup procedures when maintaining the application, configuring its services or preparing acceptance tests.')

H('SCOPE AND LIMITATION',True)
S('Scope')
for t in [
'Account access: registration, sign-in and sign-out, profile updates, password changes, email recovery codes and administrator-assisted account recovery.',
'Reservations: date and capacity checks, a four-step booking wizard, multi-room submissions, a staff calendar, pending edits, confirmation, rejection, cancellation, check-in and check-out.',
'Accommodation and guest records: room and cottage descriptions, capacity, nightly rates, availability, guest history, search, sorting, pagination and archive or restore actions.',
'Payments: full-balance or 50% reservation-fee selections, cash and configured merchant QR options, proof submission, staff verification, receipts, balances, controlled voiding and separate cancellation settlement records.',
'Guest coordination: service and support requests with image attachments, arrival preferences, announcements, post-stay feedback and administrator-quoted rescheduling.',
'Operations: maintenance assignments, temperature devices and history, role-based dashboards, in-app notifications, audit history and filtered report exports.',
'Communication: SMTP password recovery and queued booking-related emails when the mail service and email worker are configured.'
]:B(t)
S('Limitations',True)
for t in [
'The application serves one resort. It does not implement multi-property administration, payroll, inventory accounting or a complete accounting system.',
'Each reservation is priced by nights for one accommodation unit. A grouped request creates separate per-unit records. Day-tour descriptions in room text do not establish a separate day-use pricing engine.',
'Pending, confirmed and checked-in reservations block conflicting dates. Pending requests have no automatic expiry, so personnel must review abandoned requests.',
'Merchant QR payments require external payment by the guest and verification by reception. Uploading a screenshot is not proof that funds were received. The application does not directly charge a wallet or send refunds.',
'Demo checkout code exists but is disabled in the current configuration. Historical demo receipts are marked as simulations and must not be treated as actual cash received.',
'Email depends on valid SMTP settings and network access. Queued reservation messages also require the background worker. SMTP acceptance does not guarantee inbox delivery.',
'Temperature monitoring requires compatible hardware, power and network connectivity. Historical software tests exercised HTTP ingestion; they did not establish physical sensor accuracy or safety certification.',
'Production capacity, recovery targets and real-world stakeholder acceptance require deployment testing. Historical test counts do not certify every later code change.'
]:B(t)

H('HARDWARE AND SOFTWARE NEEDED',True)
S('Hardware')
P('A host computer must run the Apache web server, PHP application and MariaDB or MySQL database. A desktop, laptop, tablet or smartphone with a modern browser can act as a client. Other devices need a network connection to the host; localhost refers only to the device on which the browser is running.')
P('For a small classroom demonstration, a dual-core computer with 4 GB RAM and several gigabytes of free storage is a practical starting point, not a measured minimum. Additional storage is needed for uploaded payment proofs, database records and backups. A stable local router or access point is needed for multiple clients and the sensor.')
P('Temperature monitoring additionally requires an ESP32 development board, a DHT22 sensor, a suitable USB cable and power supply, and the wiring required by the sensor module. The supplied example uses GPIO 4. Physical wiring and calibration must be checked before field deployment.')
S('Software')
for t in [
'Windows with XAMPP or an equivalent Apache and PHP 8 environment; MariaDB 10.4 or MySQL 8 compatible database support.',
'PHP extensions for PDO MySQL, sessions, mbstring, iconv and fileinfo; writable private storage and session directories.',
'A modern browser such as Chrome, Edge or Firefox. The recorded browser checks used Chrome; other browsers should be included in acceptance testing.',
'Composer dependencies, including PHPMailer, and a configured SMTP account for email functions. Core pages use locally bundled frontend libraries.',
'Arduino IDE, ESP32 board support and the Adafruit DHT and Unified Sensor libraries when uploading the optional sensor firmware.',
'A code editor for maintenance and phpMyAdmin or an equivalent database tool for controlled import, export and backup operations.'
]:B(t)

H('TECHNOLOGY STACK USED',True)
S('Interface and browser behavior')
P('HTML and CSS define the pages and visual layout. Bootstrap 5 provides the responsive grid, navigation, forms and modal components, while Bootstrap Icons supplies interface symbols. Vanilla JavaScript and the Fetch API update records, availability and dashboards without requiring a full page reload. Chart.js presents summaries and temperature trends. SweetAlert2 provides confirmation and feedback dialogs.')
S('Application and database')
P('Native PHP 8 handles routes, sessions, permission checks, validation and business workflows. Apache serves the application and enforces private-directory rules. PDO prepared statements connect PHP to MariaDB or MySQL. InnoDB transactions and row locks protect allocation and payment updates; stored decimal amounts and integer-cent calculations support consistent balances.')
P('The database links users to roles and optional guest profiles. Reservations connect guests to facilities, with optional reservation groups and multiple payment entries. Related records support maintenance, monitoring, guest requests, feedback, payment slips, reschedule requests, email delivery and cancellation settlements. Historical business records are retained when master records are archived.')
S('Communication and supporting libraries')
P('PHPMailer sends email through configured SMTP. A PHP worker processes queued reservation emails. FPDF generates PDF reports, while CSV and Excel-compatible SpreadsheetML exports support further review. The bundled QR library supports the optional demonstration checkout. ESP32 firmware posts temperature samples to the PHP sensor endpoint using a device bearer key.')
S('Security controls')
P('The application applies role-based authorization, guest ownership checks, password hashing, session renewal, idle expiry, CSRF validation, output escaping and request validation. Device secrets and reset credentials are stored as hashes. Upload endpoints validate image types and restrict access to attachments. These controls still require deployment configuration and ongoing security review.')

H('SCREENSHOTS OF THE SYSTEM',True)
P('The following project captures illustrate the public page and operating modules. Test accounts, balances and temperatures shown are demonstration data. Captures from earlier revisions may use older menu labels; the user manual describes the current source behavior.')
def picture(file,caption,crop_bottom=None):
    p=add();p.paragraph_format.keep_with_next=True
    p.paragraph_format.space_after=Pt(6)
    im=Image.open(ROOT/file);w,h=im.size
    visible_h=h if crop_bottom is None else crop_bottom
    shape=p.add_run().add_picture(str(ROOT/file),width=Inches(6.35),height=Inches(6.35*visible_h/w))
    if crop_bottom is not None:
        fill=shape._inline.xpath('.//pic:blipFill')[0]
        crop=OxmlElement('a:srcRect');crop.set('b',str(round((1-visible_h/h)*100000)));fill.insert(1,crop)
    shape._inline.docPr.set('descr',caption)
    add(caption,'small')
picture('landing-blended-desktop.png','Figure 1 Public landing page with resort introduction and sign-in access')
P('The public page introduces the resort and explains how to begin a reservation. Guests sign in to access accommodation availability and booking functions in their workspace.')
S('Administrator dashboard',True)
picture('admin-updated-desktop.png','Figure 2 Administrator overview showing summary cards and daily operation queues',1100)
P('The dashboard summarizes reservations, pending requests, occupancy and recorded payments. Daily operation queues help authorized personnel locate arrivals, departures, overdue check-outs and outstanding balances. This screenshot is the upper viewport of an earlier test capture.')
S('Temperature monitoring',True)
picture('monitoring-desktop.png','Figure 3 Facility monitoring with the latest reading and a stale connection indicator')
P('Each device is associated with a facility. The screen shows temperature, configured thresholds and the last received timestamp. A stale indicator warns that the displayed value is old; it does not confirm that the current temperature is unchanged.')
P('Temperature history provides a separate view of received samples and time-based trends. The illustrated reading came from software testing and is not evidence of an installed or calibrated physical sensor.')

H('USER MANUAL',True)
S('Initial setup on a new computer')
steps([
'Start Apache and MySQL in XAMPP. Place the project in the web server directory, for example C:\\xampp\\htdocs\\webngakingbaby. Keep index.php directly inside the project folder.',
'Create an empty resort360 database and import database/database.sql. Alternatively, use the supplied CLI installer after configuring an empty target database. Never import the initial schema over a database containing operating records.',
'Copy config/local.example.php to config/local.php and enter the database connection settings. Keep credentials private. Ensure Apache can write to storage and storage/sessions.',
'For an existing database, back it up and apply the migrations required by its current schema. The tools directory contains migrations for reservations, payment proofs, guest features, communication and settlements. Check the applicable migration before running it.',
'Run tools/setup.php with the XAMPP PHP executable in a private terminal to create the first administrator. Use Team & accounts to create reception and staff accounts. Guests register through the sign-in page.',
'Open http://localhost/webngakingbaby/ on the host. For another network device, use the host computer’s LAN address. Verify accommodation names, capacities, prices and policies before accepting actual reservations.'
])
S('Optional services')
P('Install Composer dependencies if needed and configure SMTP in the private local configuration. Run tools/start_reservation_email_worker.ps1 while queued reservation email delivery is required; restart the worker after a computer restart. Configure the resort’s actual merchant QR files through config/payment_options.php and verify each destination before use. Keep demo checkout disabled for real payment operations.')

S('Guest account and reservation',True)
steps([
'Open the public page and select the sign-in option. Register a guest account if you do not already have one, then sign in with your email and password.',
'Open Reservations or the booking area and choose New reservation. Enter the arrival date, departure date and number of guests.',
'Review available rooms or cottages, capacities and quoted totals. Use the booking wizard to select suitable accommodation and allocate guests when more than one unit is needed.',
'Complete the guest and booking details. Review the dates, unit selection, guest count, rate and total before submitting.',
'Save the booking reference. A new request is pending until authorized personnel review it. A grouped request has separate reservation records, balances and status for each accommodation.',
'Open your reservation details to check progress. Pending bookings can be edited subject to validation. Confirmed or checked-in bookings follow their permitted status workflow rather than unrestricted editing.'
])
S('Guest payment process')
steps([
'Open the payment slip associated with the booking. Choose an available cash or electronic payment option and review the cancellation policy.',
'Choose the amount needed to reach the 50% reservation fee or choose the full outstanding balance. After the 50% amount is covered, select the remaining balance when settling the booking.',
'For cash, arrange payment with reception. For a configured merchant QR, complete the transfer outside the application, check the merchant and amount, then provide the transaction reference and a valid receipt image where requested.',
'Wait for reception to verify actual receipt of funds. Check the updated slip, receipt and balance after verification. A pending slip or uploaded screenshot is not a paid receipt.'
])

S('Guest changes and assistance',True)
S('Rescheduling a confirmed reservation')
P('Open the confirmed reservation, request different dates and provide a reason. The administrator reviews availability and quotes any additional fee. Review the new total and accept or decline the quote. Original dates remain in effect until acceptance. The server checks availability again, preserves recorded payment credit and updates the payment slip after acceptance.')
S('Cancellation and settlement')
P('Cancel an eligible pending or confirmed reservation through its available action. Review the policy before confirming. The implemented guest-cancellation policy treats 50% of the booking total as a non-refundable reservation fee. Reception reviews any recorded payments and the remaining settlement; resort-initiated cancellations are handled separately. Refund entries record money already returned outside the system and do not initiate a transfer.')
S('Service requests and feedback')
P('Use the service or support area to choose a category, enter a subject and describe the concern. Link your own reservation when relevant, select priority and preferred service time where offered, and attach a valid image if needed. Check the response and status. When personnel have addressed an in-progress request, use the available resolution confirmation.')
P('Review announcements and update arrival preferences for an eligible upcoming stay. After check-out, submit a rating and optional review for the completed reservation. Only one feedback entry is accepted per stay. A valid email feedback link can also be used when supplied by the system.')
S('Password recovery and account safety')
P('Choose Forgot password on the sign-in page, request the email code and enter the received 8-digit code with a new password before its 30-minute expiry. If email is unavailable, contact an administrator for identity-verified recovery. Deactivated accounts require reactivation. Sign out after using a shared device.')

S('Reception and reservation management',True)
steps([
'Sign in with a receptionist or administrator account. Review the dashboard and reservation calendar to identify pending requests, arrivals, departures and outstanding balances.',
'Search Reservations by reference, guest, dates or status. Open the details and check the selected unit, capacity, dates and quoted total before confirming or rejecting a pending request.',
'Create or update guest records when handling a walk-in or assisted booking. Select an available room or cottage; the server rechecks capacity and date conflicts when saving.',
'Open the payment slip or payment ledger. Verify cash or the actual transfer received, match the amount and reference, and record the receipt. Do not use a screenshot alone as verification.',
'Check in a confirmed reservation within its reserved stay. Before check-out, review all receipts and settle the outstanding balance. The system rejects check-out while a balance remains.',
'Respond to guest requests, review cancellations and coordinate any settlement. Keep a clear explanation of actions taken. An administrator must review and quote reschedule requests.',
'If a payment was recorded incorrectly, refer it to an administrator for a reasoned void. Preserve the original ledger entry and record the appropriate correction rather than deleting history.'
])
S('Booking rules to remember')
P('Arrival is included and departure is excluded when detecting overlaps, so a departing guest and an arriving guest can use the same unit on the same date. Pending, confirmed and checked-in reservations reserve inventory. A maintenance ticket does not automatically change room availability; an authorized administrator manages that state separately.')
P('For a multi-room submission, review each reservation and balance individually. A shared group reference does not make confirmation, cancellation or payment status a single group-wide action.')

S('Administration and resort staff',True)
S('Accounts and accommodation records')
P('Administrators open Team & accounts to create accounts, set roles, activate or deactivate access and issue recovery credentials. The last active administrator cannot be removed through demotion or deactivation. In Rooms & cottages, maintain the name, type, capacity, nightly rate and description. Resolve active reservations before archiving or making a conflicting availability change.')
S('Maintenance and monitoring')
P('Authorized staff open Maintenance, select a facility, describe the issue and set its priority and assignment. Update the task from open to in progress and provide resolution details before completion. Review monitoring indicators and temperature history as part of facility checks.')
P('An administrator adds a monitoring device and saves its one-time key privately. Configure the ESP32 with the host LAN endpoint api/sensor.php and the supplied device key, then upload the firmware. Confirm incoming readings and deliberately stop samples to verify stale detection. Compare the physical sensor with a reference instrument before relying on it operationally.')
S('Reports and audit history')
P('Administrators select a report, apply date and text filters, and review the results before printing or downloading CSV, Excel-compatible XLS or PDF output. Use the same filters when comparing exports and dashboards. Review the Activity log for important record changes and confirm that demo entries are not reported as actual money received.')
S('Routine backup and recovery')
P('Export the database to a protected location outside the public web directory and back up private uploaded payment proofs in storage/payment-proofs. Protect configuration secrets separately. Test restoration to a different database before relying on a backup. Establish an approved backup frequency, retention period and responsible person for actual operation.')

S('Common problems and corrective actions',True)
S('The page or database cannot be reached')
P('Check that Apache and MySQL are running and that the URL points to the correct project folder. Confirm the configured database name, port and credentials. On another device, use the server LAN address rather than localhost. Technical personnel can review the private PHP error log without exposing it to guests.')
S('A reservation cannot be saved')
P('Recheck arrival and departure dates, guest count, unit capacity and availability. Another request may have reserved the unit after the availability screen loaded. Refresh the results and select another valid option. Do not change database rows to bypass conflict checks.')
S('A payment remains pending or check-out is blocked')
P('Ask reception to match the transfer reference with money actually received. Confirm that the receipt is recorded against the correct reservation and has not been voided. A remaining balance must be settled before check-out. Do not submit the same real transfer twice to resolve a display delay.')
S('An email or temperature update is missing')
P('For email, check SMTP configuration, network access, the recipient address and the background worker for queued messages. For monitoring, check sensor power, Wi-Fi, endpoint address, device enablement and bearer key. A stale reading is historical information; verify the physical condition separately.')
S('A feature is unavailable to a user')
P('Confirm the assigned role and account status with an administrator. Guests can view only their own records, and resort staff have a narrower workspace than reception or administration. Reauthenticate after a password reset or expired idle session. Do not share administrator credentials to work around a role restriction.')

H('CONCLUSION',True)
P('Resort360 brings reservations, guest records, payments, maintenance and temperature monitoring into a shared web application for MNB Beach Resort. Its role-based workflows connect guest self-service with reception and administration, while transaction controls help preserve booking and payment consistency. Guest requests, feedback, rescheduling and communication features extend support across the stay.')
P('The repository records successful earlier integration and browser checks, including booking conflicts, ownership restrictions, balances and sensor ingestion. The baseline report records 204 checks passed on 14 November 2026; later records describe additional admin checks. These results support the tested versions and scenarios. They do not replace testing of subsequent changes, physical sensor validation or acceptance by resort personnel.')
H('RECOMMENDATION')
for t in [
'Conduct acceptance testing with the owner, receptionist, staff and guests using approved prices, cancellation policies and realistic reservation scenarios.',
'Run the current regression tests after changes, with focused checks for payment verification, proof uploads, cancellation settlement, email delivery and rescheduling.',
'Separate demonstration records from actual operating transactions. Keep demo checkout disabled and verify real merchant QR destinations before deployment.',
'Configure HTTPS, restricted database access and protected backups before wider network access. Test restoration of the database and uploaded proof files.',
'Calibrate the ESP32 sensor, verify network coverage and train personnel to interpret missing or stale readings. Measure system capacity and maintain a documented support process.'
]:B(t)

H('CURRICULUM VITAE',True)
for member in range(1,6):
    S(f'Project member {member}',newpage=member in (3,5))
    for t in ['Full name: [Given name Middle name Surname]', 'Email: [Member email]', 'Program and year: [Program and year level]', 'Education: [Institution and dates]', 'Technical skills: [Member skills]', 'Project contribution: [Specific work completed]', 'Relevant experience or training: [Details]']:
        p=P(t);p.paragraph_format.space_after=Pt(6)
    P('')

# Insert a compact, explicit contents list; page values are filled after Word pagination.
romans=['I','II','III','IV','V','VI','VII','VIII','IX','X','XI']
pages=[3,3,4,5,7,8,9,12,18,18,19]
for i,t in enumerate(toc):
    p=toc_anchor.insert_paragraph_before(f'{romans[i]}. {t}\t{pages[i]}')
    p.style=d.styles['Body Text'];p.paragraph_format.space_after=Pt(14)
    p.paragraph_format.left_indent=Inches(.3)
    p.paragraph_format.tab_stops.add_tab_stop(Inches(6.6),WD_TAB_ALIGNMENT.RIGHT,WD_TAB_LEADER.DOTS)
    for r in p.runs:r.font.size=Pt(14);r.font.color.rgb=RGBColor(0,0,0)

raw=WORK/'assembled.docx';d.save(raw)
# Preserve untouched reference parts byte-for-byte.
allowed={'word/document.xml','word/styles.xml','word/_rels/document.xml.rels','[Content_Types].xml','word/settings.xml'}
with ZipFile(raw) as rz,ZipFile(OUT,'w',ZIP_DEFLATED) as oz:
    for n in rz.namelist():oz.writestr(n,rz.read(n) if n in allowed or n not in z.namelist() else z.read(n))
with ZipFile(OUT) as f:
    changed=[n for n in z.namelist() if n not in allowed and (n not in f.namelist() or f.read(n)!=z.read(n))]
    assert not changed,changed
assert sha256(REF.read_bytes()).hexdigest() in contract
print(OUT)
print('Original package parts preserved outside authorized edit parts')
